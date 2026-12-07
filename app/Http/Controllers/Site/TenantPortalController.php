<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Issue;
use App\Models\IssueUpdate;
use App\Models\Message;
use App\Models\Photo;
use App\Models\Tenancy;
use App\Services\ImagePipeline;
use App\Services\MessageSummariser;
use App\Services\RentLedger;
use App\Support\Catalog;
use App\Support\Money;
use App\Support\Notify;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

/**
 * A tenant's private page, reached from a link only they have: report a repair
 * or a complaint (with photos), send a message, and see how things are going.
 * No password to remember. Only updates marked "tenant can see" appear here.
 */
class TenantPortalController extends Controller
{
    public function show(string $token, RentLedger $ledger): Response
    {
        $tenancy = $this->tenancy($token);
        $tenancy->load(['tenant', 'property', 'room', 'charges', 'payments']);

        $issues = Issue::query()->where('tenancy_id', $tenancy->id)
            ->where(fn ($q) => $q->open()->orWhere('resolved_at', '>=', now()->subDays(60)))
            ->with(['updates' => fn ($q) => $q->where('visible_to_tenant', true), 'photos'])
            ->latest('reported_at')->get();

        $position = $ledger->position($tenancy);

        return Inertia::render('site/TenantPortal', [
            'token' => $token,
            'tenant' => ['firstName' => $tenancy->tenant->first_name],
            'home' => [
                'place' => $tenancy->placeName(),
                'name' => $tenancy->property->name,
                'hasGas' => $tenancy->property->has_gas,
                'endsOn' => $tenancy->ends_on?->format('l j F Y'),
            ],
            'issues' => $issues->map(fn (Issue $i) => [
                'id' => $i->id,
                'reference' => $i->reference,
                'kind' => $i->kind,
                'title' => $i->title,
                'category' => $i->categoryLabel(),
                'status' => $i->status,
                'statusLabel' => Catalog::label(Catalog::ISSUE_STATUSES, $i->status),
                'open' => $i->isOpen(),
                'reportedAt' => $i->reported_at->toIso8601String(),
                'scheduledFor' => $i->scheduled_for?->toIso8601String(),
                'photos' => $i->photos->map(fn (Photo $p) => $p->toImage('160px', 480))->all(),
                'updates' => $i->updates->map(fn (IssueUpdate $u) => ['id' => $u->id, 'body' => $u->body, 'at' => $u->created_at->toIso8601String()])->all(),
            ])->values(),
            'rent' => [
                'amount' => Money::format($tenancy->rent_amount),
                'frequency' => $tenancy->rent_frequency,
                'balance' => $position['balance'],
                'balanceLabel' => Money::format(max(0, $position['balance'])),
                'credit' => $position['balance'] < 0 ? Money::format(-$position['balance']) : null,
                'nextDue' => $position['next_due'] ?? null,
            ],
            'bankNote' => setting('bank_details_note'),
            'repairCategories' => collect(Catalog::REPAIR_CATEGORIES)->map(fn ($label, $value) => compact('value', 'label'))->values(),
            'complaintCategories' => collect(Catalog::COMPLAINT_CATEGORIES)->map(fn ($label, $value) => compact('value', 'label'))->values(),
        ])->withViewData('noindex', true);
    }

    public function report(Request $request, string $token, MessageSummariser $summariser, ImagePipeline $images): RedirectResponse
    {
        $tenancy = $this->tenancy($token);
        $data = $request->validate([
            'kind' => ['required', Rule::in(['repair', 'complaint'])],
            'category' => ['required', Rule::in(array_keys($request->input('kind') === 'complaint' ? Catalog::COMPLAINT_CATEGORIES : Catalog::REPAIR_CATEGORIES))],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['required', 'string', 'max:5000'],
            'location' => ['nullable', 'string', 'max:120'],
            'access_notes' => ['nullable', 'string', 'max:1000'],
            'photos' => ['nullable', 'array', 'max:4'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:12288'],
        ], [
            'title.required' => 'Please say in a few words what the problem is.',
            'description.required' => 'Please tell us a bit more, so the right person comes.',
            'photos.*.max' => 'Each photo needs to be smaller than 12 MB.',
        ]);

        $tenancy->load('tenant', 'property', 'room');
        $result = $summariser->summarise($data['title']."\n".$data['description'], ['tenant' => $tenancy->tenant->first_name, 'received_at' => now()]);

        $issue = Issue::query()->create([
            'kind' => $data['kind'],
            'category' => $data['category'],
            'title' => $data['title'],
            'description' => $data['description'],
            'location' => $data['location'] ?? null,
            'access_notes' => $data['access_notes'] ?? null,
            'priority' => $data['kind'] === 'repair' ? $result['priority'] : 'routine',
            'source' => 'tenant_link',
            'property_id' => $tenancy->property_id,
            'room_id' => $tenancy->room_id,
            'tenancy_id' => $tenancy->id,
            'reporter_name' => $tenancy->tenant->fullName(),
            'reporter_phone' => $tenancy->tenant->phone,
            'reporter_email' => $tenancy->tenant->email,
        ]);
        $summariser->refresh($issue);

        foreach ($request->file('photos', []) as $i => $photo) {
            try {
                $images->store($photo, $issue, ['alt' => 'Photo of the problem, sent by '.$tenancy->tenant->first_name, 'sort_order' => $i]);
            } catch (Throwable $e) {
                report($e);
            }
        }

        Activity::log('issue_reported', $tenancy->tenant->first_name.' reported "'.$issue->title.'" ('.$issue->reference.')', $issue);
        $urgent = in_array($issue->priority, ['emergency', 'urgent'], true);
        Notify::admins(
            ($issue->kind === 'complaint' ? 'Complaint' : 'Repair').' from '.$tenancy->tenant->first_name.': '.$issue->title,
            array_filter([
                $tenancy->placeName().'. Reference '.$issue->reference.'.',
                'Priority: '.Catalog::PRIORITIES[$issue->priority]['label'].'. Reply by '.$issue->respond_by?->format('l j F, g:ia').'.',
                $issue->summary['ask'] ?? null,
            ]),
            route('admin.issues.show', $issue),
            'Open the repair',
            $issue->priority === 'emergency',
            kind: $urgent ? 'urgent_repair' : 'repair',
            text: ($issue->priority === 'emergency' ? 'Emergency' : ($urgent ? 'Urgent' : ($issue->kind === 'complaint' ? 'Complaint' : 'Repair')))
                .' from '.$tenancy->tenant->first_name.': '.$issue->title.', '.$tenancy->placeName().'.',
        );

        $this->toast('Thank you. We have it: your reference is '.$issue->reference.'.'.($urgent ? ' We will be in touch very soon.' : ''));

        return to_route('tenant.portal', $token);
    }

    public function message(Request $request, string $token, MessageSummariser $summariser): RedirectResponse
    {
        $tenancy = $this->tenancy($token);
        $data = $request->validate(['body' => ['required', 'string', 'max:5000']], ['body.required' => 'Please write your message first.']);

        $tenancy->load('tenant', 'property', 'room');
        $message = Message::query()->create([
            'channel' => 'tenant_link',
            'tenant_id' => $tenancy->tenant_id,
            'property_id' => $tenancy->property_id,
            'from_name' => $tenancy->tenant->fullName(),
            'from_contact' => $tenancy->tenant->email ?? $tenancy->tenant->phone,
            'body' => $data['body'],
            'received_at' => now(),
        ]);
        $summariser->refresh($message);

        Activity::log('message_received', 'Message from '.$tenancy->tenant->first_name, $message);
        Notify::admins(
            'Message from '.$tenancy->tenant->first_name.' ('.$tenancy->placeName().')',
            array_filter([
                ...array_slice($message->summary['points'] ?? [], 0, 3),
                ($message->summary['ask'] ?? null) ? 'They ask: '.$message->summary['ask'] : null,
            ]),
            route('admin.messages.show', $message),
            'Read and reply',
            $message->urgency === 'high',
            kind: 'message',
            text: 'Message from '.$tenancy->tenant->first_name.' ('.$tenancy->placeName().')'.($message->urgency === 'high' ? ', looks urgent' : '').'.',
        );

        $this->toast('Message sent. Thank you.');

        return to_route('tenant.portal', $token);
    }

    private function tenancy(string $token): Tenancy
    {
        return Tenancy::findByPortalToken($token) ?? abort(404);
    }
}
