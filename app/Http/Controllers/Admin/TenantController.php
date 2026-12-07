<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Document;
use App\Models\Enquiry;
use App\Models\Issue;
use App\Models\Message;
use App\Models\Tenancy;
use App\Models\Tenant;
use App\Services\RentLedger;
use App\Services\Tenancies;
use App\Support\Catalog;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/** The people who live in the homes. */
class TenantController extends Controller
{
    public function index(Request $request, RentLedger $ledger): Response
    {
        $filters = $request->validate([
            'show' => ['nullable', 'in:current,past,all'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $show = $filters['show'] ?? 'current';
        $term = $filters['q'] ?? null;

        $tenants = Tenant::query()
            ->with(['currentTenancy.property', 'currentTenancy.room', 'currentTenancy.charges', 'currentTenancy.payments'])
            ->when($show === 'current', fn ($q) => $q->whereHas('tenancies', fn ($t) => $t->whereIn('status', ['upcoming', 'active', 'ending'])))
            ->when($show === 'past', fn ($q) => $q->whereDoesntHave('tenancies', fn ($t) => $t->whereIn('status', ['upcoming', 'active', 'ending'])))
            ->when($term, function ($q) use ($term) {
                $like = '%'.addcslashes($term, '%_\\').'%';
                $q->where(fn ($w) => $w->where('first_name', 'like', $like)->orWhere('last_name', 'like', $like)
                    ->orWhere('email', 'like', $like)->orWhere('phone', 'like', $like));
            })
            ->orderBy('first_name')->orderBy('last_name')
            ->paginate(50)->withQueryString()
            ->through(function (Tenant $t) use ($ledger) {
                $tenancy = $t->currentTenancy;
                $position = $tenancy ? $ledger->position($tenancy) : null;

                return [
                    'id' => $t->id,
                    'name' => $t->fullName(),
                    'phone' => $t->phone,
                    'email' => $t->email,
                    'place' => $tenancy?->placeName(),
                    'status' => $tenancy?->status,
                    'statusLabel' => $tenancy ? Catalog::label(Catalog::TENANCY_STATUSES, $tenancy->status) : 'Moved out',
                    'rent' => $tenancy ? Money::format($tenancy->rent_amount).($tenancy->rent_frequency === 'weekly' ? ' a week' : ' a month') : null,
                    'balance' => $position['balance'] ?? 0,
                    'balanceLabel' => $position && $position['balance'] > 0 ? Money::format($position['balance']).' owed' : ($position && $position['balance'] < 0 ? Money::format(-$position['balance']).' in credit' : 'Up to date'),
                    'url' => route('admin.tenants.show', $t),
                    'tenancyUrl' => $tenancy ? route('admin.tenancies.show', $tenancy) : null,
                ];
            });

        return Inertia::render('admin/Tenants/Index', [
            'tenants' => $tenants,
            'filters' => ['show' => $show, 'q' => $term ?? ''],
        ]);
    }

    /** One form for a new tenant and where they live. */
    public function create(Request $request): Response
    {
        $enquiry = $request->integer('enquiry') ? Enquiry::query()->find($request->integer('enquiry')) : null;
        $names = $enquiry ? preg_split('/\s+/', trim($enquiry->name), 2) : [];

        return Inertia::render('admin/Tenants/Create', [
            'homes' => Lookups::homes(),
            'options' => Catalog::forAdmin(),
            'initial' => [
                'property_id' => $request->integer('property') ?: $enquiry?->property_id,
                'room_id' => $request->integer('room') ?: $enquiry?->room_id,
                'enquiry_id' => $enquiry?->id,
                'first_name' => $names[0] ?? null,
                'last_name' => $names[1] ?? null,
                'email' => $enquiry?->email,
                'phone' => $enquiry?->phone,
                'starts_on' => $enquiry?->move_in_on?->toDateString(),
            ],
            'fromEnquiry' => $enquiry ? ['id' => $enquiry->id, 'name' => $enquiry->name, 'url' => route('admin.enquiries.show', $enquiry)] : null,
        ]);
    }

    public function store(Request $request, Tenancies $tenancies): RedirectResponse
    {
        $person = $request->validate($this->personRules());
        $home = $request->boolean('add_tenancy', true) ? TenancyController::validateTenancy($request, withTenant: false) : null;

        $tenancy = DB::transaction(function () use ($person, $home, $tenancies) {
            $tenant = Tenant::query()->create($person);

            return $home ? $tenancies->start($home + ['tenant_id' => $tenant->id]) : $tenant;
        });

        if ($tenancy instanceof Tenancy) {
            $this->toast($tenancy->tenant->fullName().' added. Next: tick off the move-in checklist.');

            return to_route('admin.tenancies.show', $tenancy);
        }

        Activity::log('tenant_created', $tenancy->fullName().' added', $tenancy);
        $this->toast($tenancy->fullName().' added.');

        return to_route('admin.tenants.show', $tenancy);
    }

    public function show(Tenant $tenant, RentLedger $ledger): Response
    {
        $tenant->load(['tenancies.property', 'tenancies.room', 'documents']);

        return Inertia::render('admin/Tenants/Show', [
            'tenant' => $this->details($tenant) + [
                'name' => $tenant->fullName(),
                'isSample' => $tenant->is_sample,
                'rightToRentDue' => $tenant->right_to_rent_expires_on && $tenant->right_to_rent_expires_on->lte(today()->addDays(60)),
            ],
            'tenancies' => $tenant->tenancies->map(function (Tenancy $t) use ($ledger) {
                $position = $ledger->position($t);

                return [
                    'id' => $t->id,
                    'place' => $t->placeName(),
                    'status' => $t->status,
                    'statusLabel' => Catalog::label(Catalog::TENANCY_STATUSES, $t->status),
                    'startsOn' => $t->starts_on->toDateString(),
                    'endsOn' => $t->ends_on?->toDateString(),
                    'rent' => Money::format($t->rent_amount),
                    'balance' => $position['balance'],
                    'url' => route('admin.tenancies.show', $t),
                ];
            }),
            'messages' => Message::query()->where('tenant_id', $tenant->id)->latest('received_at')->limit(15)->get()
                ->map(fn (Message $m) => [
                    'id' => $m->id,
                    'receivedAt' => $m->received_at->toIso8601String(),
                    'short' => $m->summary['points'][0] ?? str($m->body)->limit(90)->toString(),
                    'status' => $m->status,
                    'url' => route('admin.messages.show', $m),
                ]),
            'issues' => Issue::query()->whereIn('tenancy_id', $tenant->tenancies->pluck('id'))->latest('reported_at')->limit(15)->get()
                ->map(fn (Issue $i) => [
                    'id' => $i->id,
                    'reference' => $i->reference,
                    'title' => $i->title,
                    'status' => $i->status,
                    'statusLabel' => Catalog::label(Catalog::ISSUE_STATUSES, $i->status),
                    'open' => $i->isOpen(),
                    'url' => route('admin.issues.show', $i),
                ]),
            'documents' => $tenant->documents->map(fn (Document $d) => $d->toListItem())->values(),
        ]);
    }

    public function edit(Tenant $tenant): Response
    {
        return Inertia::render('admin/Tenants/Edit', [
            'tenant' => $this->details($tenant) + ['name' => $tenant->fullName()],
        ]);
    }

    public function update(Request $request, Tenant $tenant): RedirectResponse
    {
        $tenant->update($request->validate($this->personRules(partial: true)));
        $this->toast('Saved.');

        return to_route('admin.tenants.show', $tenant);
    }

    public function destroy(Tenant $tenant): RedirectResponse
    {
        if ($tenant->tenancies()->whereIn('status', ['upcoming', 'active', 'ending'])->exists()) {
            $this->toast($tenant->first_name.' still has a tenancy. Mark it as moved out first.', 'error');

            return back();
        }

        $name = $tenant->fullName();
        $tenant->delete();
        Activity::log('tenant_deleted', $name.' removed');
        $this->toast($name.' removed.');

        return to_route('admin.tenants.index');
    }

    private function personRules(bool $partial = false): array
    {
        return [
            'first_name' => [$partial ? 'sometimes' : 'required', 'string', 'max:80'],
            'last_name' => ['sometimes', 'nullable', 'string', 'max:80'],
            'email' => ['sometimes', 'nullable', 'email', 'max:190'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:40'],
            'emergency_name' => ['sometimes', 'nullable', 'string', 'max:120'],
            'emergency_phone' => ['sometimes', 'nullable', 'string', 'max:40'],
            'right_to_rent_checked_on' => ['sometimes', 'nullable', 'date', 'before_or_equal:today'],
            'right_to_rent_expires_on' => ['sometimes', 'nullable', 'date'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:10000'],
        ];
    }

    private function details(Tenant $tenant): array
    {
        return [
            'id' => $tenant->id,
            'first_name' => $tenant->first_name,
            'last_name' => $tenant->last_name,
            'email' => $tenant->email,
            'phone' => $tenant->phone,
            'emergency_name' => $tenant->emergency_name,
            'emergency_phone' => $tenant->emergency_phone,
            'right_to_rent_checked_on' => $tenant->right_to_rent_checked_on?->toDateString(),
            'right_to_rent_expires_on' => $tenant->right_to_rent_expires_on?->toDateString(),
            'notes' => $tenant->notes,
        ];
    }
}
