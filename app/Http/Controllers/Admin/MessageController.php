<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Issue;
use App\Models\Message;
use App\Models\Tenant;
use App\Services\MessageSummariser;
use App\Support\Catalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Texts, WhatsApps and emails from tenants, pasted in (or sent through the
 * tenant's private link), each with a short version: the key points, what
 * they're asking for, any safety worries, and replies ready to copy.
 */
class MessageController extends Controller
{
    private const SOURCES = ['sms' => 'text', 'whatsapp' => 'text', 'email' => 'email', 'phone' => 'phone', 'letter' => 'admin', 'website' => 'website', 'tenant_link' => 'tenant_link'];

    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'status' => ['nullable', 'in:new,done,archived,all'],
            'topic' => ['nullable', Rule::in(array_keys(Catalog::MESSAGE_TOPICS))],
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $status = $filters['status'] ?? 'new';

        $messages = Message::query()->with(['tenant', 'property:id,name', 'issue:id,reference'])
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->when($filters['topic'] ?? null, fn ($q, $topic) => $q->where('topic', $topic))
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where(fn ($w) => $w->where('body', 'like', '%'.addcslashes($term, '%_\\').'%')->orWhere('from_name', 'like', '%'.addcslashes($term, '%_\\').'%')))
            ->orderByRaw("CASE urgency WHEN 'high' THEN 0 WHEN 'normal' THEN 1 ELSE 2 END")
            ->latest('received_at')
            ->paginate(20)->withQueryString()
            ->through(fn (Message $m) => $this->row($m));

        return Inertia::render('admin/Messages/Index', [
            'messages' => $messages,
            'filters' => ['status' => $status, 'topic' => $filters['topic'] ?? null, 'q' => $filters['q'] ?? ''],
            'counts' => Message::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'topics' => collect(Catalog::MESSAGE_TOPICS)->map(fn ($label, $value) => compact('value', 'label'))->values(),
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('admin/Messages/Create', [
            'tenants' => $this->tenants(),
            'homes' => Lookups::homes(),
            'channels' => collect(Catalog::MESSAGE_CHANNELS)->except('tenant_link')->map(fn ($label, $value) => compact('value', 'label'))->values(),
            'initial' => ['tenant_id' => $request->integer('tenant') ?: null],
        ]);
    }

    public function store(Request $request, MessageSummariser $summariser): RedirectResponse
    {
        $data = $request->validate([
            'body' => ['required', 'string', 'max:20000'],
            'channel' => ['required', Rule::in(array_keys(Catalog::MESSAGE_CHANNELS))],
            'tenant_id' => ['nullable', 'exists:tenants,id'],
            'property_id' => ['nullable', 'exists:properties,id'],
            'from_name' => ['nullable', 'string', 'max:120'],
            'from_contact' => ['nullable', 'string', 'max:190'],
            'received_at' => ['nullable', 'date', 'before_or_equal:now'],
        ], ['body.required' => 'Paste or type the message first.']);

        $tenant = isset($data['tenant_id']) ? Tenant::query()->with('currentTenancy')->find($data['tenant_id']) : null;

        $message = Message::query()->create([
            'body' => trim($data['body']),
            'channel' => $data['channel'],
            'tenant_id' => $tenant?->id,
            'property_id' => $data['property_id'] ?? $tenant?->currentTenancy?->property_id,
            'from_name' => $data['from_name'] ?? $tenant?->fullName(),
            'from_contact' => $data['from_contact'] ?? ($data['channel'] === 'email' ? $tenant?->email : $tenant?->phone),
            'received_at' => $data['received_at'] ?? now(),
            'created_by' => $request->user()->id,
        ]);
        $summariser->refresh($message);

        Activity::log('message_added', 'Message from '.($message->from_name ?: 'someone').' added', $message);
        $this->toast('Saved. Here is the short version.');

        return to_route('admin.messages.show', $message);
    }

    public function show(Message $message): Response
    {
        $message->load(['tenant.currentTenancy.property', 'tenant.currentTenancy.room', 'property:id,name', 'issue', 'creator:id,name']);
        $tenancy = $message->tenant?->currentTenancy;

        return Inertia::render('admin/Messages/Show', [
            'message' => $this->row($message) + [
                'body' => $message->body,
                'summary' => $message->summary,
                'signals' => $message->signals,
                'reply' => $message->reply,
                'tenantId' => $message->tenant_id,
                'propertyId' => $message->property_id,
                'fromContact' => $message->from_contact,
                'createdBy' => $message->creator?->name,
            ],
            'tenant' => $message->tenant ? [
                'id' => $message->tenant->id,
                'name' => $message->tenant->fullName(),
                'firstName' => $message->tenant->first_name,
                'phone' => $message->tenant->phone,
                'email' => $message->tenant->email,
                'place' => $tenancy?->placeName(),
                'tenancyId' => $tenancy?->id,
                'portalUrl' => $tenancy?->portalUrl(),
                'url' => route('admin.tenants.show', $message->tenant),
            ] : null,
            'related' => $message->tenant_id
                ? Message::query()->where('tenant_id', $message->tenant_id)->whereKeyNot($message->id)->latest('received_at')->limit(5)->get()->map(fn (Message $m) => $this->row($m))
                : [],
            'tenants' => $this->tenants(),
            'homes' => Lookups::homes(),
            'options' => [
                'topics' => collect(Catalog::MESSAGE_TOPICS)->map(fn ($label, $value) => compact('value', 'label'))->values(),
                'repairCategories' => collect(Catalog::REPAIR_CATEGORIES)->map(fn ($label, $value) => compact('value', 'label'))->values(),
                'complaintCategories' => collect(Catalog::COMPLAINT_CATEGORIES)->map(fn ($label, $value) => compact('value', 'label'))->values(),
                'priorities' => collect(Catalog::PRIORITIES)->map(fn ($p, $value) => ['value' => $value, 'label' => $p['label'], 'hint' => $p['hint']])->values(),
            ],
        ]);
    }

    public function update(Request $request, Message $message): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['sometimes', 'in:new,done,archived'],
            'reply' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'tenant_id' => ['sometimes', 'nullable', 'exists:tenants,id'],
            'property_id' => ['sometimes', 'nullable', 'exists:properties,id'],
            'topic' => ['sometimes', 'nullable', Rule::in(array_keys(Catalog::MESSAGE_TOPICS))],
            'urgency' => ['sometimes', 'in:high,normal,low'],
        ]);

        $message->update($data);
        $this->toast(match ($data['status'] ?? null) {
            'done' => 'Marked as dealt with.',
            'archived' => 'Put away.',
            'new' => 'Back on the to-do list.',
            default => 'Saved.',
        });

        return back();
    }

    public function destroy(Message $message): RedirectResponse
    {
        $message->delete();
        $this->toast('Message deleted.');

        return to_route('admin.messages.index');
    }

    public function summarise(Message $message, MessageSummariser $summariser): RedirectResponse
    {
        $summariser->refresh($message);
        $this->toast('Short version made again.');

        return back();
    }

    /** Turn a message into a repair or complaint record, keeping the link between them. */
    public function makeIssue(Request $request, Message $message, MessageSummariser $summariser): RedirectResponse
    {
        $kind = $request->input('kind') === 'complaint' ? 'complaint' : 'repair';
        $data = $request->validate([
            'kind' => ['required', 'in:repair,complaint'],
            'category' => ['required', Rule::in(array_keys($kind === 'complaint' ? Catalog::COMPLAINT_CATEGORIES : Catalog::REPAIR_CATEGORIES))],
            'title' => ['required', 'string', 'max:200'],
            'priority' => ['required', Rule::in(array_keys(Catalog::PRIORITIES))],
        ]);

        $message->load('tenant.currentTenancy');
        $tenancy = $message->tenant?->currentTenancy;

        $issue = Issue::query()->create($data + [
            'description' => $message->body,
            'source' => self::SOURCES[$message->channel] ?? 'admin',
            'property_id' => $message->property_id ?? $tenancy?->property_id,
            'room_id' => $tenancy?->room_id,
            'tenancy_id' => $tenancy?->id,
            'reporter_name' => $message->tenant?->fullName() ?? $message->from_name,
            'reporter_phone' => $message->tenant?->phone,
            'reporter_email' => $message->tenant?->email,
            'reported_at' => $message->received_at,
        ]);
        $summariser->refresh($issue);

        $message->update(['issue_id' => $issue->id, 'status' => 'done']);
        Activity::log('issue_created', $issue->reference.' "'.$issue->title.'" made from a message', $issue);
        $this->toast(($kind === 'complaint' ? 'Complaint' : 'Repair').' '.$issue->reference.' made from the message.');

        return to_route('admin.issues.show', $issue);
    }

    private function row(Message $m): array
    {
        return [
            'id' => $m->id,
            'from' => $m->from_name ?: ($m->tenant?->fullName() ?? 'Unknown'),
            'tenant' => $m->tenant?->fullName(),
            'property' => $m->property?->name,
            'channel' => $m->channel,
            'channelLabel' => Catalog::label(Catalog::MESSAGE_CHANNELS, $m->channel),
            'receivedAt' => $m->received_at->toIso8601String(),
            'topic' => $m->topic,
            'topicLabel' => $m->topic ? Catalog::label(Catalog::MESSAGE_TOPICS, $m->topic) : null,
            'urgency' => $m->urgency,
            'status' => $m->status,
            'short' => $m->summary['ask'] ?? ($m->summary['points'][0] ?? str($m->body)->limit(120)->toString()),
            'points' => array_slice($m->summary['points'] ?? [], 0, 3),
            'hazards' => $m->signals['hazards'] ?? [],
            'words' => $m->wordCount(),
            'source' => $m->summary['source'] ?? 'local',
            'issue' => $m->issue ? ['reference' => $m->issue->reference, 'url' => route('admin.issues.show', $m->issue)] : null,
            'url' => route('admin.messages.show', $m),
        ];
    }

    private function tenants(): array
    {
        return Tenant::query()->with('currentTenancy.property', 'currentTenancy.room')->orderBy('first_name')->get()
            ->map(fn (Tenant $t) => [
                'id' => $t->id,
                'name' => $t->fullName(),
                'place' => $t->currentTenancy?->placeName(),
                'propertyId' => $t->currentTenancy?->property_id,
                'current' => (bool) $t->currentTenancy,
            ])->sortByDesc('current')->values()->all();
    }
}
