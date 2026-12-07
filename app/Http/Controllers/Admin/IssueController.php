<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Expense;
use App\Models\Issue;
use App\Models\IssueUpdate;
use App\Models\Message;
use App\Models\Photo;
use App\Models\Tenancy;
use App\Services\ImagePipeline;
use App\Services\MessageSummariser;
use App\Support\Catalog;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

/** Repairs and complaints, from first report to fixed. */
class IssueController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'kind' => ['nullable', 'in:repair,complaint'],
            'status' => ['nullable', 'in:open,closed,all'],
            'priority' => ['nullable', Rule::in(array_keys(Catalog::PRIORITIES))],
            'property' => ['nullable', 'integer'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $status = $filters['status'] ?? 'open';

        $issues = Issue::query()->with(['property:id,name', 'room:id,name', 'contact:id,name,company'])
            ->when($filters['kind'] ?? null, fn ($q, $kind) => $q->where('kind', $kind))
            ->when($status === 'open', fn ($q) => $q->open())
            ->when($status === 'closed', fn ($q) => $q->whereNotIn('status', Catalog::OPEN_ISSUE_STATUSES))
            ->when($filters['priority'] ?? null, fn ($q, $p) => $q->where('priority', $p))
            ->when($filters['property'] ?? null, fn ($q, $id) => $q->where('property_id', $id))
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where(fn ($w) => $w->where('title', 'like', '%'.addcslashes($term, '%_\\').'%')->orWhere('reference', 'like', '%'.addcslashes($term, '%_\\').'%')))
            ->orderByRaw("CASE priority WHEN 'emergency' THEN 0 WHEN 'urgent' THEN 1 WHEN 'routine' THEN 2 ELSE 3 END")
            ->latest('reported_at')
            ->paginate(25)->withQueryString()
            ->through(fn (Issue $i) => $this->row($i));

        return Inertia::render('admin/Issues/Index', [
            'issues' => $issues,
            'filters' => ['kind' => $filters['kind'] ?? null, 'status' => $status, 'priority' => $filters['priority'] ?? null, 'property' => $filters['property'] ?? null, 'q' => $filters['q'] ?? ''],
            'homes' => Lookups::homes(),
            'counts' => [
                'open' => Issue::query()->open()->count(),
                'emergency' => Issue::query()->open()->where('priority', 'emergency')->count(),
                'overdue' => Issue::query()->open()->whereNull('acknowledged_at')->where('respond_by', '<', now())->count(),
            ],
            'priorities' => collect(Catalog::PRIORITIES)->map(fn ($p, $value) => ['value' => $value, 'label' => $p['label']])->values(),
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('admin/Issues/Create', [
            'homes' => Lookups::homes(),
            'tenancies' => Lookups::tenancies(),
            'contacts' => Lookups::contacts(),
            'options' => $this->options(),
            'initial' => [
                'kind' => $request->query('kind') === 'complaint' ? 'complaint' : 'repair',
                'property_id' => $request->integer('property') ?: null,
                'tenancy_id' => $request->integer('tenancy') ?: null,
            ],
        ]);
    }

    public function store(Request $request, MessageSummariser $summariser, ImagePipeline $images): RedirectResponse
    {
        $data = $this->validated($request);
        $tenancy = isset($data['tenancy_id']) ? Tenancy::query()->with('tenant')->find($data['tenancy_id']) : null;

        if (empty($data['priority'])) {
            $data['priority'] = $data['kind'] === 'repair'
                ? $summariser->summarise($data['title']."\n".$data['description'], ['received_at' => now()])['priority']
                : 'routine';
        }

        // Anything left blank on the form is filled in from the tenancy, if one was chosen.
        $issue = Issue::query()->create(collect($data)->except('photos')->reject(fn ($v) => $v === null || $v === '')->all() + [
            'property_id' => $tenancy?->property_id,
            'room_id' => $tenancy?->room_id,
            'reporter_name' => $tenancy?->tenant?->fullName(),
            'reporter_phone' => $tenancy?->tenant?->phone,
            'reporter_email' => $tenancy?->tenant?->email,
        ]);
        $summariser->refresh($issue);
        $this->storePhotos($request, $issue, $images);

        Activity::log('issue_created', $issue->reference.' "'.$issue->title.'" logged', $issue);
        $this->toast(($issue->kind === 'complaint' ? 'Complaint ' : 'Repair ').$issue->reference.' logged.');

        return to_route('admin.issues.show', $issue);
    }

    public function show(Issue $issue): Response
    {
        $issue->load(['property', 'room', 'tenancy.tenant', 'contact', 'assignee:id,name', 'updates.user:id,name', 'photos', 'documents']);
        $messages = Message::query()->where('issue_id', $issue->id)->latest('received_at')->get();
        $expenses = Expense::query()->where('issue_id', $issue->id)->get();

        return Inertia::render('admin/Issues/Show', [
            'issue' => $this->row($issue) + [
                'description' => $issue->description,
                'summary' => $issue->summary,
                'location' => $issue->location,
                'accessNotes' => $issue->access_notes,
                'source' => $issue->source,
                'sourceLabel' => Catalog::label(Catalog::ISSUE_SOURCES, $issue->source),
                'reporter' => ['name' => $issue->reporter_name, 'phone' => $issue->reporter_phone, 'email' => $issue->reporter_email],
                'acknowledgedAt' => $issue->acknowledged_at?->toIso8601String(),
                'resolvedAt' => $issue->resolved_at?->toIso8601String(),
                'costEstimate' => $issue->cost_estimate,
                'costFinal' => $issue->cost_final,
                'propertyId' => $issue->property_id,
                'roomId' => $issue->room_id,
                'tenancyId' => $issue->tenancy_id,
                'contactId' => $issue->contact_id,
                'assignedTo' => $issue->assigned_to,
                'category' => $issue->category,
                'tenant' => $issue->tenancy?->tenant ? [
                    'name' => $issue->tenancy->tenant->fullName(),
                    'firstName' => $issue->tenancy->tenant->first_name,
                    'phone' => $issue->tenancy->tenant->phone,
                    'url' => route('admin.tenancies.show', $issue->tenancy),
                    'portalUrl' => $issue->tenancy->portalUrl(),
                ] : null,
                'contact' => $issue->contact ? ['name' => $issue->contact->displayName(), 'phone' => $issue->contact->phone, 'email' => $issue->contact->email] : null,
            ],
            'updates' => $issue->updates->map(fn (IssueUpdate $u) => [
                'id' => $u->id,
                'type' => $u->type,
                'body' => $u->body,
                'meta' => $u->meta,
                'visible' => $u->visible_to_tenant,
                'who' => $u->user?->name,
                'at' => $u->created_at->toIso8601String(),
            ]),
            'photos' => $issue->photos->map(fn (Photo $p) => $p->toImage('(min-width: 768px) 25vw, 50vw', 480)),
            'messages' => $messages->map(fn (Message $m) => ['id' => $m->id, 'from' => $m->from_name, 'at' => $m->received_at->toIso8601String(), 'url' => route('admin.messages.show', $m)]),
            'expenses' => $expenses->map(fn (Expense $e) => ['id' => $e->id, 'description' => $e->description, 'amount' => Money::format($e->amount), 'paid' => (bool) $e->paid_on]),
            'homes' => Lookups::homes(),
            'tenancies' => Lookups::tenancies(),
            'contacts' => Lookups::contacts(),
            'users' => Lookups::users(),
            'options' => $this->options(),
        ]);
    }

    public function update(Request $request, Issue $issue): RedirectResponse
    {
        $data = $this->validated($request, partial: true, kind: $issue->kind);
        $before = $issue->status;

        $issue->fill(collect($data)->except('photos')->all());

        if ($issue->isDirty('status')) {
            if ($issue->status !== 'new' && ! $issue->acknowledged_at) {
                $issue->acknowledged_at = now();
            }
            if (in_array($issue->status, ['resolved', 'closed'], true) && ! $issue->resolved_at) {
                $issue->resolved_at = now();
            }
            if (in_array($issue->status, Catalog::OPEN_ISSUE_STATUSES, true)) {
                $issue->resolved_at = null;
            }
        }
        if ($issue->isDirty('priority') && ! $issue->acknowledged_at) {
            $issue->respond_by = Issue::respondBy($issue->priority, $issue->reported_at->toImmutable());
        }

        $issue->save();

        if ($before !== $issue->status) {
            $issue->updates()->create([
                'user_id' => $request->user()->id,
                'type' => 'status',
                'body' => $request->input('status_note') ?: null,
                'meta' => ['from' => $before, 'to' => $issue->status],
                'visible_to_tenant' => $request->boolean('tell_tenant', true),
            ]);
            Activity::log('issue_status', $issue->reference.' is now "'.Catalog::label(Catalog::ISSUE_STATUSES, $issue->status).'"', $issue);
        }

        $this->toast('Saved.');

        return back();
    }

    public function destroy(Issue $issue, ImagePipeline $images): RedirectResponse
    {
        $issue->photos->each(fn (Photo $p) => $images->delete($p));
        $reference = $issue->reference;
        $issue->delete();
        $this->toast($reference.' deleted.');

        return to_route('admin.issues.index');
    }

    /** A note, a reply sent to the tenant, or something the tenant said. */
    public function addUpdate(Request $request, Issue $issue): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', 'in:note,reply,tenant'],
            'body' => ['required', 'string', 'max:5000'],
            'visible_to_tenant' => ['boolean'],
        ]);

        $issue->updates()->create($data + ['user_id' => $request->user()->id]);

        if ($data['type'] === 'reply' && ! $issue->acknowledged_at) {
            $issue->forceFill(['acknowledged_at' => now(), 'status' => $issue->status === 'new' ? 'acknowledged' : $issue->status])->save();
        }

        $this->toast($data['type'] === 'note' ? 'Note added.' : 'Added to the history.');

        return back();
    }

    public function addPhotos(Request $request, Issue $issue, ImagePipeline $images): RedirectResponse
    {
        $request->validate([
            'photos' => ['required', 'array', 'max:8'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:15360'],
        ]);
        $count = $this->storePhotos($request, $issue, $images);
        $this->toast($count === 1 ? 'Photo added.' : $count.' photos added.');

        return back();
    }

    private function storePhotos(Request $request, Issue $issue, ImagePipeline $images): int
    {
        $count = 0;
        foreach ($request->file('photos', []) as $file) {
            try {
                $images->store($file, $issue, ['alt' => 'Photo for '.$issue->reference.': '.$issue->title]);
                $count++;
            } catch (Throwable $e) {
                report($e);
            }
        }

        return $count;
    }

    private function validated(Request $request, bool $partial = false, ?string $kind = null): array
    {
        $kind ??= $request->input('kind') === 'complaint' ? 'complaint' : 'repair';
        $required = $partial ? 'sometimes' : 'required';
        $this->pounds($request, ['cost_estimate', 'cost_final']);

        return $request->validate([
            'kind' => $partial ? ['exclude'] : ['required', 'in:repair,complaint'],
            'property_id' => ['nullable', 'exists:properties,id'],
            'room_id' => ['nullable', 'exists:rooms,id'],
            'tenancy_id' => ['nullable', 'exists:tenancies,id'],
            'contact_id' => ['nullable', 'exists:contacts,id'],
            'assigned_to' => ['nullable', 'exists:users,id'],
            'category' => [$required, Rule::in(array_keys($kind === 'complaint' ? Catalog::COMPLAINT_CATEGORIES : Catalog::REPAIR_CATEGORIES))],
            'title' => [$required, 'string', 'max:200'],
            'description' => [$required, 'string', 'max:10000'],
            'priority' => [$partial ? 'sometimes' : 'nullable', Rule::in(array_keys(Catalog::PRIORITIES))],
            'status' => ['sometimes', Rule::in(array_keys(Catalog::ISSUE_STATUSES))],
            'source' => ['sometimes', Rule::in(array_keys(Catalog::ISSUE_SOURCES))],
            'reporter_name' => ['nullable', 'string', 'max:120'],
            'reporter_phone' => ['nullable', 'string', 'max:40'],
            'reporter_email' => ['nullable', 'email', 'max:190'],
            'location' => ['nullable', 'string', 'max:120'],
            'access_notes' => ['nullable', 'string', 'max:2000'],
            'hazard' => ['sometimes', 'boolean'],
            'scheduled_for' => ['nullable', 'date'],
            'cost_estimate' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'cost_final' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'photos' => ['nullable', 'array', 'max:8'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:15360'],
        ]);
    }

    private function row(Issue $i): array
    {
        return [
            'id' => $i->id,
            'reference' => $i->reference,
            'kind' => $i->kind,
            'title' => $i->title,
            'categoryLabel' => $i->categoryLabel(),
            'priority' => $i->priority,
            'priorityLabel' => Catalog::PRIORITIES[$i->priority]['label'] ?? $i->priority,
            'status' => $i->status,
            'statusLabel' => Catalog::label(Catalog::ISSUE_STATUSES, $i->status),
            'open' => $i->isOpen(),
            'overdue' => $i->isOverdue(),
            'hazard' => $i->hazard,
            'property' => $i->property?->name,
            'room' => $i->room?->name,
            'contactName' => $i->contact?->displayName(),
            'reportedAt' => $i->reported_at->toIso8601String(),
            'respondBy' => $i->respond_by?->toIso8601String(),
            'scheduledFor' => $i->scheduled_for?->toIso8601String(),
            'short' => $i->summary['ask'] ?? ($i->summary['points'][0] ?? null),
            'url' => route('admin.issues.show', $i),
        ];
    }

    private function options(): array
    {
        $list = fn (array $items) => collect($items)->map(fn ($label, $value) => ['value' => $value, 'label' => is_array($label) ? $label['label'] : $label])->values();

        return [
            'repairCategories' => $list(Catalog::REPAIR_CATEGORIES),
            'complaintCategories' => $list(Catalog::COMPLAINT_CATEGORIES),
            'priorities' => collect(Catalog::PRIORITIES)->map(fn ($p, $value) => ['value' => $value, 'label' => $p['label'], 'hint' => $p['hint']])->values(),
            'statuses' => $list(Catalog::ISSUE_STATUSES),
            'sources' => $list(Catalog::ISSUE_SOURCES),
        ];
    }
}
