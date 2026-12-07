<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Expense;
use App\Models\Payment;
use App\Models\Property;
use App\Models\Tenancy;
use App\Services\RentLedger;
use App\Services\StripePayments;
use App\Support\Catalog;
use App\Support\Money;
use App\Support\TaxYear;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Money in and out for a tax year (6 April to 5 April), grouped the way
 * HMRC's property pages and Making Tax Digital updates ask for it.
 */
class MoneyController extends Controller
{
    public function index(Request $request, RentLedger $ledger): Response
    {
        $year = TaxYear::fromLabel($request->query('year')) ?? TaxYear::containing();
        $payments = $this->payments($year);
        $expenses = $this->expenses($year);
        $canManage = $request->user()->can('manage money');

        $income = (int) $payments->sum('amount');
        $finance = (int) $expenses->where('category', 'finance')->sum('amount');
        $costs = (int) $expenses->where('category', '!=', 'finance')->sum('amount');

        return Inertia::render('admin/Money/Index', [
            'year' => ['label' => $year->label(), 'long' => $year->longLabel(), 'returnDue' => $year->returnDue()->toDateString()],
            'years' => collect(range(0, 3))->map(fn ($n) => (new TaxYear(TaxYear::containing()->startYear - $n))->label()),
            'summary' => [
                'income' => $income,
                'rent' => (int) $payments->whereNotNull('tenancy_id')->sum('amount'),
                'stays' => (int) $payments->whereNotNull('booking_id')->sum('amount'),
                'costs' => $costs,
                'finance' => $finance,
                'profit' => $income - $costs,
            ],
            'months' => $this->months($year, $payments, $expenses),
            'quarters' => collect($year->quarters())->map(fn (array $q) => [
                'number' => $q['number'],
                'label' => $q['start']->format('j M').' to '.$q['end']->format('j M Y'),
                'due' => $q['due']->toDateString(),
                'income' => (int) $payments->filter(fn (Payment $p) => $p->paid_on->betweenIncluded($q['start'], $q['end']))->sum('amount'),
                'costs' => (int) $expenses->filter(fn (Expense $e) => $e->paid_on->betweenIncluded($q['start'], $q['end']))->sum('amount'),
                'state' => today()->gt($q['end']) ? (today()->gt($q['due']) ? 'past' : 'due') : (today()->gte($q['start']) ? 'current' : 'future'),
            ]),
            'byCategory' => $expenses->groupBy('category')->map(fn (Collection $rows, string $category) => [
                'category' => $category,
                'label' => Catalog::label(Catalog::EXPENSE_CATEGORIES, $category),
                'mtd' => Catalog::EXPENSE_CATEGORIES[$category]['mtd'] ?? 'other',
                'total' => (int) $rows->sum('amount'),
                'count' => $rows->count(),
            ])->sortByDesc('total')->values(),
            'byHome' => $this->byHome($payments, $expenses),
            'arrears' => $this->arrears($ledger),
            'recentPayments' => Payment::query()->with(['tenancy.tenant', 'tenancy.property', 'tenancy.room', 'booking.property'])
                ->latest('paid_on')->latest('id')->limit(15)->get()
                ->map(fn (Payment $p) => [
                    'id' => $p->id,
                    'paidOn' => $p->paid_on->toDateString(),
                    'who' => $p->tenancy?->tenant?->fullName() ?? $p->booking?->guest_name ?? 'Payment',
                    'place' => $p->tenancy?->placeName() ?? $p->booking?->property?->name,
                    'amount' => Money::format($p->amount),
                    'method' => Catalog::label(Catalog::PAYMENT_METHODS, $p->method),
                    'reference' => $p->reference,
                    'note' => $p->note,
                ]),
            'unpaidBills' => Expense::query()->with('property:id,name')->whereNull('paid_on')->orderByRaw('due_on is null')->orderBy('due_on')->limit(20)->get()
                ->map(fn (Expense $e) => [
                    'id' => $e->id,
                    'description' => $e->description,
                    'supplier' => $e->supplier,
                    'property' => $e->property?->name,
                    'amount' => Money::format($e->amount),
                    'dueOn' => $e->due_on?->toDateString(),
                    'overdue' => $e->due_on?->isPast() ?? false,
                ]),
            'tenancies' => $canManage ? Lookups::tenancies() : [],
            'bookings' => $canManage ? $this->bookingChoices() : [],
            'homes' => $canManage ? Lookups::homes() : [],
            'contacts' => $canManage ? Lookups::contacts() : [],
            'options' => [
                'paymentMethods' => collect(Catalog::PAYMENT_METHODS)->except('stripe')->map(fn ($label, $value) => compact('value', 'label'))->values(),
                'chargeKinds' => collect(Catalog::CHARGE_KINDS)->map(fn ($label, $value) => compact('value', 'label'))->values(),
                'expenseCategories' => collect(Catalog::EXPENSE_CATEGORIES)->map(fn ($c, $value) => ['value' => $value, 'label' => $c['label']])->values(),
            ],
            'mtd' => [
                'enabled' => (bool) setting('mtd_enabled'),
                'grossLastYear' => (int) $this->payments($year->previous())->sum('amount'),
            ],
            'stripe' => StripePayments::enabled(),
            'canManage' => $canManage,
        ]);
    }

    /** Every payment in and cost out for the tax year, as a spreadsheet for the accountant or MTD software. */
    public function export(Request $request): StreamedResponse
    {
        $year = TaxYear::fromLabel($request->query('year')) ?? TaxYear::containing();
        $payments = $this->payments($year);
        $expenses = $this->expenses($year);
        $pounds = fn (int $pence) => number_format($pence / 100, 2, '.', '');

        $rows = collect();
        foreach ($payments as $p) {
            $rows->push([
                'date' => $p->paid_on,
                'cols' => [
                    $p->paid_on->format('d/m/Y'), 'In',
                    $p->tenancy?->property?->name ?? $p->booking?->property?->name ?? '',
                    $p->tenancy?->tenant?->fullName() ?? $p->booking?->guest_name ?? '',
                    $p->tenancy ? 'Rent: '.$p->tenancy->placeName() : ($p->booking ? 'Short stay: '.$p->booking->check_in->format('j M').' to '.$p->booking->check_out->format('j M Y') : ($p->note ?: 'Payment')),
                    $p->tenancy ? 'Rent' : ($p->booking ? 'Short stay' : 'Other income'),
                    $p->tenancy || $p->booking ? 'periodAmount' : 'otherIncome',
                    Catalog::label(Catalog::PAYMENT_METHODS, $p->method),
                    $p->reference ?? '',
                    $pounds($p->amount),
                ],
            ]);
        }
        foreach ($expenses as $e) {
            $rows->push([
                'date' => $e->paid_on,
                'cols' => [
                    $e->paid_on->format('d/m/Y'), 'Out',
                    $e->property?->name ?? 'Shared',
                    $e->supplier ?? $e->contact?->displayName() ?? '',
                    $e->description,
                    Catalog::label(Catalog::EXPENSE_CATEGORIES, $e->category),
                    Catalog::EXPENSE_CATEGORIES[$e->category]['mtd'] ?? 'other',
                    '',
                    '',
                    $pounds(-$e->amount),
                ],
            ]);
        }
        $rows = $rows->sortBy(fn ($r) => $r['date']->toDateString())->values();

        $totals = $expenses->groupBy(fn (Expense $e) => Catalog::EXPENSE_CATEGORIES[$e->category]['mtd'] ?? 'other')
            ->map(fn (Collection $group) => (int) $group->sum('amount'))->sortKeys();

        $name = 'money-'.$year->label().'.csv';

        return response()->streamDownload(function () use ($rows, $year, $payments, $totals, $pounds) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");   // so Excel shows the £ sign correctly
            fputcsv($out, ['Property income and costs', 'Tax year '.$year->label(), $year->longLabel()]);
            fputcsv($out, []);
            fputcsv($out, ['Date', 'In or out', 'Home', 'Who', 'Description', 'Category', 'MTD category', 'Paid by', 'Reference', 'Amount (£)']);
            foreach ($rows as $row) {
                fputcsv($out, $row['cols']);
            }
            fputcsv($out, []);
            fputcsv($out, ['Totals for MTD']);
            fputcsv($out, ['periodAmount (rent and short stays)', $pounds((int) $payments->filter(fn ($p) => $p->tenancy_id || $p->booking_id)->sum('amount'))]);
            fputcsv($out, ['otherIncome', $pounds((int) $payments->filter(fn ($p) => ! $p->tenancy_id && ! $p->booking_id)->sum('amount'))]);
            foreach ($totals as $category => $total) {
                fputcsv($out, [$category, $pounds($total)]);
            }
            fputcsv($out, []);
            fputcsv($out, ['Mortgage interest (residentialFinancialCost) is not taken off profit: it gets a basic-rate tax credit instead. Please check figures with an accountant.']);
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=utf-8']);
    }

    /** @return Collection<int, Payment> */
    private function payments(TaxYear $year): Collection
    {
        return Payment::query()->with(['tenancy.tenant', 'tenancy.property', 'tenancy.room', 'booking.property'])
            ->whereBetween('paid_on', [$year->start()->toDateString(), $year->end()->toDateString()])
            ->orderBy('paid_on')->get();
    }

    /** Costs actually paid in the tax year. @return Collection<int, Expense> */
    private function expenses(TaxYear $year): Collection
    {
        return Expense::query()->with(['property', 'contact'])
            ->whereNotNull('paid_on')
            ->whereBetween('paid_on', [$year->start()->toDateString(), $year->end()->toDateString()])
            ->orderBy('paid_on')->get();
    }

    private function months(TaxYear $year, Collection $payments, Collection $expenses): array
    {
        $months = [];
        // Tax months run 6th to 5th; label each by the calendar month it mostly covers.
        for ($i = 0; $i < 12; $i++) {
            $start = $year->start()->addMonthsNoOverflow($i);
            $end = $start->addMonthNoOverflow()->subDay();
            $months[] = [
                'label' => $start->format('M'),
                'income' => (int) $payments->filter(fn (Payment $p) => $p->paid_on->betweenIncluded($start, $end))->sum('amount'),
                'costs' => (int) $expenses->filter(fn (Expense $e) => $e->paid_on->betweenIncluded($start, $end))->sum('amount'),
                'future' => $start->isFuture(),
            ];
        }

        return $months;
    }

    private function byHome(Collection $payments, Collection $expenses): array
    {
        $homes = Property::query()->withTrashed()->orderBy('sort_order')->get(['id', 'name']);
        $rows = $homes->map(function (Property $home) use ($payments, $expenses) {
            $in = (int) $payments->filter(fn (Payment $p) => ($p->tenancy?->property_id ?? $p->booking?->property_id) === $home->id)->sum('amount');
            $out = (int) $expenses->where('property_id', $home->id)->where('category', '!=', 'finance')->sum('amount');

            return ['name' => $home->name, 'income' => $in, 'costs' => $out, 'profit' => $in - $out];
        })->filter(fn ($row) => $row['income'] || $row['costs'])->values();

        $shared = (int) $expenses->whereNull('property_id')->where('category', '!=', 'finance')->sum('amount');
        if ($shared) {
            $rows->push(['name' => 'Shared costs (not for one home)', 'income' => 0, 'costs' => $shared, 'profit' => -$shared]);
        }

        return $rows->all();
    }

    private function arrears(RentLedger $ledger): array
    {
        return Tenancy::query()->current()->with(['tenant', 'property', 'room', 'charges', 'payments'])->get()
            ->map(fn (Tenancy $t) => ['tenancy' => $t, 'position' => $ledger->position($t)])
            ->filter(fn ($row) => $row['position']['balance'] > 0)
            ->sortByDesc(fn ($row) => $row['position']['balance'])
            ->map(fn ($row) => [
                'id' => $row['tenancy']->id,
                'name' => $row['tenancy']->tenant->fullName(),
                'place' => $row['tenancy']->placeName(),
                'balance' => $row['position']['balance'],
                'balanceLabel' => Money::format($row['position']['balance']),
                'daysOverdue' => $row['position']['days_overdue'],
                'monthsBehind' => $row['position']['months_behind'],
                'url' => route('admin.tenancies.show', $row['tenancy']),
            ])->values()->all();
    }

    private function bookingChoices(): array
    {
        return Booking::query()->with('property:id,name')->whereIn('status', ['confirmed', 'enquiry'])
            ->whereBetween('check_in', [CarbonImmutable::today()->subDays(90)->toDateString(), CarbonImmutable::today()->addDays(120)->toDateString()])
            ->orderBy('check_in')->get()
            ->map(fn (Booking $b) => [
                'id' => $b->id,
                'label' => ($b->guest_name ?: Catalog::label(Catalog::BOOKING_PLATFORMS, $b->platform).' guest').', '.$b->property?->name.', from '.$b->check_in->format('j M'),
            ])->all();
    }
}
