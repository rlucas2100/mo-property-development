<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Document;
use App\Models\Issue;
use App\Models\PaymentRequest;
use App\Models\Property;
use App\Models\Tenancy;
use App\Models\Tenant;
use App\Services\RentLedger;
use App\Services\StripePayments;
use App\Services\Tenancies;
use App\Support\Catalog;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** A tenancy: who lives where, the rent, the deposit, the paperwork and the money. */
class TenancyController extends Controller
{
    public function create(Request $request): Response
    {
        return Inertia::render('admin/Tenancies/Create', [
            'tenants' => Tenant::query()->orderBy('first_name')->get()
                ->map(fn (Tenant $t) => ['id' => $t->id, 'name' => $t->fullName()]),
            'homes' => Lookups::homes(),
            'options' => Catalog::forAdmin(),
            'initial' => [
                'tenant_id' => $request->integer('tenant') ?: null,
                'property_id' => $request->integer('property') ?: null,
                'room_id' => $request->integer('room') ?: null,
            ],
        ]);
    }

    public function store(Request $request, Tenancies $tenancies): RedirectResponse
    {
        $tenancy = $tenancies->start(self::validateTenancy($request));
        $this->toast('Tenancy added. Next: tick off the move-in checklist.');

        return to_route('admin.tenancies.show', $tenancy);
    }

    public function show(Tenancy $tenancy, RentLedger $ledger): Response
    {
        $tenancy->load(['tenant', 'property', 'room', 'charges', 'payments', 'documents']);
        $position = $ledger->position($tenancy);
        $statement = $ledger->statement($tenancy);

        return Inertia::render('admin/Tenancies/Show', [
            'tenancy' => $this->fields($tenancy) + [
                'place' => $tenancy->placeName(),
                'statusLabel' => Catalog::label(Catalog::TENANCY_STATUSES, $tenancy->status),
                'rentLabel' => Money::format($tenancy->rent_amount).($tenancy->rent_frequency === 'weekly' ? ' a week' : ' a month'),
                'depositLabel' => $tenancy->deposit_amount ? Money::format($tenancy->deposit_amount) : null,
                'depositDeadline' => $tenancy->depositDeadline()?->toDateString(),
                'depositLate' => $tenancy->deposit_amount && ! $tenancy->deposit_protected_on && $tenancy->depositDeadline()?->isPast(),
                'earliestRentIncrease' => $tenancy->earliestRentIncrease()->toDateString(),
                'earliestEnd' => $tenancy->notice_received_on?->addMonths(2)->toDateString(),
                'portalUrl' => $tenancy->portalUrl(),
                'isSample' => $tenancy->is_sample,
                'homeUrl' => route('admin.properties.edit', $tenancy->property),
            ],
            'tenant' => [
                'id' => $tenancy->tenant->id,
                'name' => $tenancy->tenant->fullName(),
                'firstName' => $tenancy->tenant->first_name,
                'phone' => $tenancy->tenant->phone,
                'email' => $tenancy->tenant->email,
                'url' => route('admin.tenants.show', $tenancy->tenant),
            ],
            'checklist' => $tenancy->checklist(),
            'money' => [
                'balance' => $position['balance'],
                'balanceLabel' => $position['balance'] > 0 ? Money::format($position['balance']).' owed' : ($position['balance'] < 0 ? Money::format(-$position['balance']).' in credit' : 'Up to date'),
                'daysOverdue' => $position['days_overdue'],
                'monthsBehind' => $position['months_behind'],
                'nextDue' => $position['next_due'] ? ['date' => $position['next_due']['date'], 'amount' => Money::format($position['next_due']['amount'])] : null,
                'paid' => Money::format($position['paid']),
            ],
            'statement' => $statement->reverse()->take(36)->values()->map(fn (array $line) => $line + [
                'chargeLabel' => $line['charge'] !== null ? Money::format($line['charge']) : null,
                'paymentLabel' => $line['payment'] !== null ? Money::format($line['payment']) : null,
                'balanceLabel' => Money::format($line['balance']),
            ]),
            'paymentRequests' => PaymentRequest::query()->where('tenancy_id', $tenancy->id)->latest()->limit(10)->get()
                ->map(fn (PaymentRequest $r) => [
                    'id' => $r->id,
                    'uuid' => $r->uuid,
                    'description' => $r->description,
                    'amount' => Money::format($r->amount),
                    'status' => $r->status,
                    'url' => route('pay.show', $r),
                    'createdAt' => $r->created_at->toIso8601String(),
                ]),
            'issues' => Issue::query()->where('tenancy_id', $tenancy->id)->latest('reported_at')->limit(10)->get()
                ->map(fn (Issue $i) => [
                    'id' => $i->id,
                    'reference' => $i->reference,
                    'title' => $i->title,
                    'statusLabel' => Catalog::label(Catalog::ISSUE_STATUSES, $i->status),
                    'open' => $i->isOpen(),
                    'url' => route('admin.issues.show', $i),
                ]),
            'documents' => $tenancy->documents->map(fn (Document $d) => $d->toListItem())->values(),
            'options' => Catalog::forAdmin(),
            'stripe' => StripePayments::enabled(),
        ]);
    }

    public function edit(Tenancy $tenancy): Response
    {
        $tenancy->load(['tenant', 'property', 'room']);

        return Inertia::render('admin/Tenancies/Edit', [
            'tenancy' => $this->fields($tenancy) + [
                'place' => $tenancy->placeName(),
                'tenantName' => $tenancy->tenant->fullName(),
            ],
            'homes' => Lookups::homes(),
            'options' => Catalog::forAdmin(),
        ]);
    }

    public function update(Request $request, Tenancy $tenancy, Tenancies $tenancies): RedirectResponse
    {
        $data = self::validateTenancy($request, withTenant: false, tenancy: $tenancy);

        // When the dates change (for example someone gives notice), work out the
        // status from them, unless a different status was chosen on the form.
        $statusChosen = isset($data['status']) && $data['status'] !== $tenancy->status;
        $startsOn = array_key_exists('starts_on', $data) ? CarbonImmutable::parse($data['starts_on']) : $tenancy->starts_on->toImmutable();
        $endsOn = array_key_exists('ends_on', $data)
            ? ($data['ends_on'] ? CarbonImmutable::parse($data['ends_on']) : null)
            : $tenancy->ends_on?->toImmutable();
        $datesChanged = ! $startsOn->isSameDay($tenancy->starts_on) || $endsOn?->toDateString() !== $tenancy->ends_on?->toDateString();

        if (! $statusChosen && $datesChanged && $tenancy->status !== 'ended') {
            $data['status'] = Tenancies::statusFor($startsOn, $endsOn);
        }
        if (($data['status'] ?? null) === 'ended' && ! $endsOn) {
            $data['ends_on'] = today()->toDateString();   // moved out today, unless a date was given
        }

        $increase = isset($data['rent_amount']) && $data['rent_amount'] > $tenancy->rent_amount;
        if ($increase && empty($data['last_rent_increase_on'])) {
            $data['last_rent_increase_on'] = today()->toDateString();
        }

        $tenancy->fill($data);
        $before = array_intersect_key($tenancy->getOriginal(), $tenancy->getDirty());
        $tenancy->save();

        $notes = $before ? $tenancies->changed($tenancy, $before) : [];
        if (isset($before['status'])) {
            Activity::log('tenancy_status', $tenancy->tenant->fullName().': '.Catalog::label(Catalog::TENANCY_STATUSES, $tenancy->status), $tenancy);
        }

        $this->toast(trim('Saved. '.implode(' ', $notes)));

        return to_route('admin.tenancies.show', $tenancy);
    }

    public function destroy(Tenancy $tenancy): RedirectResponse
    {
        if ($tenancy->payments()->exists()) {
            $this->toast('Payments have been recorded for this tenancy, so it can\'t be deleted. Mark it as moved out instead.', 'error');

            return back();
        }

        $tenant = $tenancy->tenant;
        $tenancy->delete();
        $this->toast('Tenancy deleted.');

        return to_route('admin.tenants.show', $tenant);
    }

    /** A new private link for the tenant. The old one stops working. */
    public function portalLink(Tenancy $tenancy): RedirectResponse
    {
        $tenancy->issuePortalToken();
        Activity::log('portal_link', 'New private link made for '.$tenancy->tenant->fullName(), $tenancy);
        $this->toast('New link made. The old link no longer works.');

        return back();
    }

    /** The rent statement as a spreadsheet (CSV), for the tenant, an accountant or a court. */
    public function statement(Tenancy $tenancy, RentLedger $ledger): StreamedResponse
    {
        $tenancy->load(['tenant', 'property', 'room']);
        $lines = $ledger->statement($tenancy)->reject(fn ($l) => $l['future']);
        $name = str($tenancy->tenant->fullName().' '.$tenancy->placeName())->slug().'-statement-'.today()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($lines, $tenancy) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");   // so Excel reads the £ sign correctly
            fputcsv($out, ['Rent statement', $tenancy->tenant->fullName(), $tenancy->placeName(), 'Printed '.today()->format('j F Y')]);
            fputcsv($out, []);
            fputcsv($out, ['Date', 'Description', 'Rent due (£)', 'Paid (£)', 'Balance owed (£)']);
            foreach ($lines as $line) {
                fputcsv($out, [
                    CarbonImmutable::parse($line['date'])->format('d/m/Y'),
                    $line['description'],
                    $line['charge'] !== null ? number_format($line['charge'] / 100, 2, '.', '') : '',
                    $line['payment'] !== null ? number_format($line['payment'] / 100, 2, '.', '') : '',
                    number_format($line['balance'] / 100, 2, '.', ''),
                ]);
            }
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=utf-8']);
    }

    /**
     * Rules for a tenancy, shared with the "new tenant" form.
     * Money arrives in pounds and is stored in pence.
     */
    public static function validateTenancy(Request $request, bool $withTenant = true, ?Tenancy $tenancy = null): array
    {
        Money::fromRequest($request, ['rent_amount', 'deposit_amount']);
        $required = $tenancy ? 'sometimes' : 'required';
        $propertyId = $request->integer('property_id') ?: $tenancy?->property_id;
        $date = ['sometimes', 'nullable', 'date'];

        $validator = validator($request->all(), [
            'tenant_id' => $withTenant && ! $tenancy ? ['required', 'exists:tenants,id'] : ['exclude'],
            'property_id' => [$required, 'exists:properties,id'],
            'room_id' => ['sometimes', 'nullable', Rule::exists('rooms', 'id')->where('property_id', $propertyId)],
            'enquiry_id' => ['sometimes', 'nullable', 'integer', 'exists:enquiries,id'],
            'other_tenants' => ['sometimes', 'nullable', 'string', 'max:255'],
            'starts_on' => [$required, 'date'],
            'ends_on' => ['sometimes', 'nullable', 'date', 'after_or_equal:starts_on'],
            'status' => ['sometimes', Rule::in(array_keys(Catalog::TENANCY_STATUSES))],
            'rent_amount' => [$required, 'integer', 'min:100', 'max:10000000'],
            'rent_frequency' => ['sometimes', 'in:monthly,weekly'],
            'rent_due_day' => ['sometimes', 'integer', 'min:1', $request->input('rent_frequency', $tenancy?->rent_frequency) === 'weekly' ? 'max:7' : 'max:28'],
            'bills_included' => ['sometimes', 'boolean'],
            'deposit_amount' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:10000000'],
            'deposit_received_on' => $date,
            'deposit_scheme' => ['sometimes', 'nullable', Rule::in(array_keys(Catalog::DEPOSIT_SCHEMES))],
            'deposit_reference' => ['sometimes', 'nullable', 'string', 'max:80'],
            'deposit_protected_on' => $date,
            'prescribed_info_served_on' => $date,
            'info_sheet_served_on' => $date,
            'gas_cert_served_on' => $date,
            'epc_served_on' => $date,
            'eicr_served_on' => $date,
            'last_rent_increase_on' => $date,
            'notice_received_on' => $date,
            'notes' => ['sometimes', 'nullable', 'string', 'max:10000'],
        ], [
            'room_id.exists' => 'Please choose a room in this home.',
            'rent_due_day.max' => 'For monthly rent, choose a day from 1 to 28 so every month has it.',
            'ends_on.after_or_equal' => 'The end date must be after the start date.',
        ]);

        // A deposit can be no more than 5 weeks' rent (6 if the rent is £50,000 a year or more).
        $validator->after(function (Validator $v) use ($request, $tenancy, $propertyId) {
            $rent = $request->input('rent_amount', $tenancy?->rent_amount);
            $deposit = $request->input('deposit_amount', $tenancy?->deposit_amount);
            if (is_int($rent) && is_int($deposit) && $deposit > 0) {
                $frequency = $request->input('rent_frequency', $tenancy?->rent_frequency ?? 'monthly');
                $yearly = $frequency === 'weekly' ? $rent * 52 : $rent * 12;
                $weeks = $yearly >= 5_000_000 ? 6 : 5;
                $max = (int) floor($yearly / 52 * $weeks);
                if ($deposit > $max) {
                    $v->errors()->add('deposit_amount', "A deposit can be no more than {$weeks} weeks' rent, which is ".Money::format($max).' here.');
                }
            }

            $property = $propertyId ? Property::query()->find($propertyId) : null;
            if ($property?->let_type === 'rooms' && ! $request->input('room_id', $tenancy?->room_id)) {
                $v->errors()->add('room_id', 'Please choose which room.');
            }
        });

        return $validator->validate();
    }

    private function fields(Tenancy $tenancy): array
    {
        return [
            'id' => $tenancy->id,
            'tenant_id' => $tenancy->tenant_id,
            'property_id' => $tenancy->property_id,
            'room_id' => $tenancy->room_id,
            'other_tenants' => $tenancy->other_tenants,
            'starts_on' => $tenancy->starts_on->toDateString(),
            'ends_on' => $tenancy->ends_on?->toDateString(),
            'status' => $tenancy->status,
            'rent_amount' => Money::toInput($tenancy->rent_amount),
            'rent_frequency' => $tenancy->rent_frequency,
            'rent_due_day' => $tenancy->rent_due_day,
            'bills_included' => $tenancy->bills_included,
            'deposit_amount' => Money::toInput($tenancy->deposit_amount),
            'deposit_received_on' => $tenancy->deposit_received_on?->toDateString(),
            'deposit_scheme' => $tenancy->deposit_scheme,
            'deposit_reference' => $tenancy->deposit_reference,
            'deposit_protected_on' => $tenancy->deposit_protected_on?->toDateString(),
            'prescribed_info_served_on' => $tenancy->prescribed_info_served_on?->toDateString(),
            'info_sheet_served_on' => $tenancy->info_sheet_served_on?->toDateString(),
            'gas_cert_served_on' => $tenancy->gas_cert_served_on?->toDateString(),
            'epc_served_on' => $tenancy->epc_served_on?->toDateString(),
            'eicr_served_on' => $tenancy->eicr_served_on?->toDateString(),
            'last_rent_increase_on' => $tenancy->last_rent_increase_on?->toDateString(),
            'notice_received_on' => $tenancy->notice_received_on?->toDateString(),
            'notes' => $tenancy->notes,
        ];
    }
}
