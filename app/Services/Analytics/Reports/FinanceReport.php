<?php

namespace App\Services\Analytics\Reports;

use App\Models\Booking;
use App\Models\Charge;
use App\Models\Expense;
use App\Models\Payment;
use App\Models\Property;
use App\Models\Tenancy;
use App\Services\Analytics\Period;
use App\Services\RentLedger;
use App\Support\Catalog;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Section 3: money in and out, rent owed, how full the homes are, what the
 * next few months should bring, and rooms against short stays. Everything
 * comes from the existing payments, charges, costs, tenancies and bookings.
 */
class FinanceReport extends Report
{
    /** Costs that are about keeping the homes in good repair. */
    public const UPKEEP = ['repairs', 'replacements', 'cleaning', 'certificates'];

    /** @var Collection<int, object> */
    private Collection $payments;

    /** @var Collection<int, Expense> */
    private Collection $expenses;

    /** @var Collection<int, Property> */
    private Collection $homes;

    private CarbonImmutable $windowStart;

    public function __construct(Period $period, ?int $propertyId, bool $withSample, private RentLedger $ledger)
    {
        parent::__construct($period, $propertyId, $withSample);
    }

    public function build(): array
    {
        $today = CarbonImmutable::today();
        $monthsEnd = $this->period->to->startOfMonth();
        $monthsStart = $monthsEnd->subMonthsNoOverflow(11)->min($this->period->from->startOfMonth())->max($monthsEnd->subMonthsNoOverflow(35));
        $this->windowStart = $monthsStart->min($this->period->previous()->from)->min($today->startOfYear()->subYears(2));

        $this->homes = Property::query()->withTrashed()->with('rooms')
            ->when($this->propertyId, fn ($q) => $q->whereKey($this->propertyId))->orderBy('sort_order')->get();
        $this->payments = $this->loadPayments();
        $this->expenses = $this->real(Expense::query())->whereNotNull('paid_on')
            ->whereBetween('paid_on', [$this->windowStart->toDateString(), $this->period->to->toDateString()])
            ->when($this->propertyId, fn ($q) => $q->where('property_id', $this->propertyId))
            ->get(['id', 'property_id', 'category', 'amount', 'paid_on']);

        $now = $this->totals($this->period);
        $before = $this->totals($this->period->previous());
        $arrears = $this->arrears();
        $occupancy = $this->occupancy($this->period);
        $occupancyBefore = $this->occupancy($this->period->previous());
        $collection = $this->collection($this->period);

        return [
            'cards' => [
                $this->card('income', 'Money in', $now['income'], $before['income'], 'money', 'Rent and short-stay payments received.'),
                $this->card('costs', 'Costs', $now['costs'], $before['costs'], 'money', 'Bills and repairs paid (not mortgage interest).', false),
                $this->card('net', 'Profit before mortgage', $now['net'], $before['net'], 'money', 'Money in, less costs.'),
                $this->card('arrears', 'Rent owed now', $arrears['total'], null, 'money', $arrears['count'] ? $arrears['count'].' '.($arrears['count'] === 1 ? 'tenancy is' : 'tenancies are').' behind.' : 'Nobody is behind with rent.', false),
                $this->card('occupancy', 'Rooms and homes let', $occupancy['rate'], $occupancyBefore['rate'], 'percent', 'Share of the time long-term rooms and homes had a tenant.'),
                $this->card('collected', 'Rent collected', $collection['rate'], $this->collection($this->period->previous())['rate'], 'percent', 'Rent received against rent due in this period.'),
            ],
            'months' => $this->months($monthsStart, $monthsEnd),
            'years' => $this->years(),
            'arrears' => $arrears,
            'collection' => $collection,
            'categories' => $this->categories(),
            'byHome' => $this->byHome($occupancy),
            'occupancy' => $occupancy,
            'forecast' => $this->forecast(),
            'lets' => $this->lets($now, $occupancy),
        ];
    }

    /** Payments with the home they belong to. */
    private function loadPayments(): Collection
    {
        return Payment::query()
            ->leftJoin('tenancies', 'tenancies.id', '=', 'payments.tenancy_id')
            ->leftJoin('bookings', 'bookings.id', '=', 'payments.booking_id')
            ->when(! $this->withSample, fn ($q) => $q->where('payments.is_sample', false))
            ->whereBetween('payments.paid_on', [$this->windowStart->toDateString(), $this->period->to->toDateString()])
            ->when($this->propertyId, fn ($q) => $q->whereRaw('COALESCE(tenancies.property_id, bookings.property_id) = ?', [$this->propertyId]))
            ->selectRaw('payments.amount, payments.paid_on, payments.tenancy_id, payments.booking_id, COALESCE(tenancies.property_id, bookings.property_id) as property_id')
            ->toBase()->get()
            ->map(function ($p) {
                $p->paid_on = CarbonImmutable::parse($p->paid_on)->startOfDay();
                $p->amount = (int) $p->amount;

                return $p;
            });
    }

    private function paymentsBetween(CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        return $this->payments->filter(fn ($p) => $p->paid_on->betweenIncluded($from, $to));
    }

    private function expensesBetween(CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        return $this->expenses->filter(fn (Expense $e) => $e->paid_on->betweenIncluded($from, $to));
    }

    /** @return array{income: int, rent: int, stays: int, costs: int, finance: int, net: int} */
    private function totals(Period $period): array
    {
        $payments = $this->paymentsBetween($period->from, $period->to);
        $expenses = $this->expensesBetween($period->from, $period->to);
        $income = (int) $payments->sum('amount');
        $costs = (int) $expenses->where('category', '!=', 'finance')->sum('amount');

        return [
            'income' => $income,
            'rent' => (int) $payments->whereNotNull('tenancy_id')->sum('amount'),
            'stays' => (int) $payments->whereNotNull('booking_id')->sum('amount'),
            'costs' => $costs,
            'finance' => (int) $expenses->where('category', 'finance')->sum('amount'),
            'net' => $income - $costs,
        ];
    }

    /** Month by month: rent, stays, costs, profit, and rent due against rent paid. */
    private function months(CarbonImmutable $start, CarbonImmutable $end): array
    {
        $due = $this->rentDue($start, $end->endOfMonth());
        $rows = [];
        for ($month = $start; $month->lte($end); $month = $month->addMonthNoOverflow()) {
            $last = $month->endOfMonth()->startOfDay();
            $payments = $this->paymentsBetween($month, $last);
            $expenses = $this->expensesBetween($month, $last);
            $rent = (int) $payments->whereNotNull('tenancy_id')->sum('amount');
            $owed = (int) ($due[$month->format('Y-m')] ?? 0);
            $costs = (int) $expenses->where('category', '!=', 'finance')->sum('amount');

            $rows[] = [
                'key' => $month->format('Y-m'),
                'label' => $month->format('M y'),
                // A month that isn't over yet says so, so its short bar doesn't look like a fall.
                'long' => $last->gt($this->period->to) ? '1 to '.$this->period->to->format('j F Y') : $month->format('F Y'),
                'rent' => $rent,
                'stays' => (int) $payments->whereNotNull('booking_id')->sum('amount'),
                'costs' => $costs,
                'upkeep' => (int) $expenses->whereIn('category', self::UPKEEP)->sum('amount'),
                'net' => (int) $payments->sum('amount') - $costs,
                'rentDue' => $owed,
                'collected' => $owed > 0 ? min(100.0, round($rent / $owed * 100, 1)) : null,
            ];
        }

        return $rows;
    }

    /** @return array<string, int> "2026-11" => rent due that month */
    private function rentDue(CarbonImmutable $from, CarbonImmutable $to): array
    {
        return $this->real(Charge::query(), 'charges.is_sample')
            ->join('tenancies', 'tenancies.id', '=', 'charges.tenancy_id')
            ->where('charges.kind', 'rent')
            ->whereBetween('charges.due_on', [$from->toDateString(), $to->toDateString()])
            ->when($this->propertyId, fn ($q) => $q->where('tenancies.property_id', $this->propertyId))
            ->get(['charges.due_on', 'charges.amount'])
            ->groupBy(fn ($c) => $c->due_on->format('Y-m'))
            ->map(fn ($rows) => (int) $rows->sum('amount'))
            ->all();
    }

    /** Rent received against rent due within the period. */
    private function collection(Period $period): array
    {
        $due = array_sum($this->rentDue($period->from, $period->to));
        $paid = (int) $this->paymentsBetween($period->from, $period->to)->whereNotNull('tenancy_id')->sum('amount');

        return ['due' => $due, 'paid' => $paid, 'rate' => $due > 0 ? min(100.0, round($paid / $due * 100, 1)) : null];
    }

    /** Calendar years: this year so far and the two before. */
    private function years(): array
    {
        $rows = [];
        $thisYear = CarbonImmutable::today()->year;
        foreach ([$thisYear - 2, $thisYear - 1, $thisYear] as $year) {
            $from = CarbonImmutable::create($year, 1, 1);
            $to = CarbonImmutable::create($year, 12, 31)->min($this->period->to);
            if ($from->lt($this->windowStart)) {
                $from = $this->windowStart;
            }
            $payments = $this->paymentsBetween($from, $to);
            $costs = (int) $this->expensesBetween($from, $to)->where('category', '!=', 'finance')->sum('amount');
            $rows[] = [
                'label' => $year === $thisYear ? $year.' so far' : (string) $year,
                'rent' => (int) $payments->whereNotNull('tenancy_id')->sum('amount'),
                'stays' => (int) $payments->whereNotNull('booking_id')->sum('amount'),
                'costs' => $costs,
                'net' => (int) $payments->sum('amount') - $costs,
            ];
        }

        return $rows;
    }

    /** Who owes rent today. */
    private function arrears(): array
    {
        $rows = $this->real(Tenancy::query())->current()
            ->when($this->propertyId, fn ($q) => $q->where('property_id', $this->propertyId))
            ->with(['tenant', 'property', 'room', 'charges', 'payments'])->get()
            ->map(fn (Tenancy $t) => ['tenancy' => $t, 'position' => $this->ledger->position($t)])
            ->filter(fn ($row) => $row['position']['balance'] > 0)
            ->sortByDesc(fn ($row) => $row['position']['balance'])->values();

        return [
            'total' => (int) $rows->sum(fn ($row) => $row['position']['balance']),
            'count' => $rows->count(),
            'list' => $rows->take(10)->map(fn ($row) => [
                'name' => $row['tenancy']->tenant?->fullName(),
                'place' => $row['tenancy']->placeName(),
                'balance' => $row['position']['balance'],
                'balanceLabel' => Money::format($row['position']['balance']),
                'daysOverdue' => $row['position']['days_overdue'],
                'url' => route('admin.tenancies.show', $row['tenancy']),
            ])->all(),
        ];
    }

    private function categories(): array
    {
        $expenses = $this->expensesBetween($this->period->from, $this->period->to);
        $total = (int) $expenses->sum('amount');

        return $expenses->groupBy('category')->map(fn (Collection $rows, string $category) => [
            'key' => $category,
            'label' => Catalog::label(Catalog::EXPENSE_CATEGORIES, $category),
            'amount' => (int) $rows->sum('amount'),
            'share' => self::share((int) $rows->sum('amount'), $total, 1),
        ])->sortByDesc('amount')->values()->all();
    }

    /** Money in, costs and profit for each home in the period. */
    private function byHome(array $occupancy): array
    {
        $payments = $this->paymentsBetween($this->period->from, $this->period->to);
        $expenses = $this->expensesBetween($this->period->from, $this->period->to)->where('category', '!=', 'finance');
        $occupied = collect($occupancy['homes'])->keyBy('id');

        $rows = $this->homes->map(function (Property $home) use ($payments, $expenses, $occupied) {
            $in = (int) $payments->where('property_id', $home->id)->sum('amount');
            $out = (int) $expenses->where('property_id', $home->id)->sum('amount');

            return [
                'id' => $home->id,
                'name' => $home->name,
                'income' => $in,
                'costs' => $out,
                'net' => $in - $out,
                'occupancy' => $occupied[$home->id]['rate'] ?? null,
            ];
        })->filter(fn ($row) => $row['income'] || $row['costs'])->sortByDesc('net')->values();

        $shared = (int) $expenses->whereNull('property_id')->sum('amount');
        if ($shared && ! $this->propertyId) {
            $rows->push(['id' => null, 'name' => 'Shared costs (not for one home)', 'income' => 0, 'costs' => $shared, 'net' => -$shared, 'occupancy' => null]);
        }

        return $rows->all();
    }

    /**
     * How full the long-term rooms and homes were, and the short-stay nights booked.
     *
     * @return array<string, mixed>
     */
    private function occupancy(Period $period): array
    {
        $from = $period->from;
        $to = $period->to->min(CarbonImmutable::today());
        if ($to->lt($from)) {
            return ['rate' => null, 'vacancy' => null, 'lostRent' => 0, 'units' => [], 'homes' => [], 'nights' => ['booked' => 0, 'available' => 0, 'rate' => null, 'nightly' => null]];
        }
        $days = (int) $from->diffInDays($to) + 1;

        $tenancies = $this->real(Tenancy::query())->whereIn('property_id', $this->homes->pluck('id'))
            ->where('starts_on', '<=', $to->toDateString())
            ->where(fn ($q) => $q->whereNull('ends_on')->orWhere('ends_on', '>=', $from->toDateString()))
            ->get(['property_id', 'room_id', 'starts_on', 'ends_on', 'status']);

        // Each room or home counts from when it was added here, or from its first
        // tenancy if that began earlier, so a home added today isn't counted as
        // empty for the months before anyone recorded it.
        $firstLet = $this->real(Tenancy::query())->whereIn('property_id', $this->homes->pluck('id'))
            ->selectRaw('property_id, room_id, min(starts_on) as first_on')->groupBy('property_id', 'room_id')->get();
        $since = fn ($added, $firstOn): ?CarbonImmutable => collect([$added, $firstOn])->filter()
            ->map(fn ($date) => CarbonImmutable::parse($date)->startOfDay())->min();

        // A whole home that also takes short stays isn't empty while guests are booked in.
        $flexibleIds = $this->homes->whereNull('deleted_at')->filter(fn (Property $home) => $home->isFlexible())->pluck('id');
        $guestStays = $flexibleIds->isEmpty() ? collect() : $this->real(Booking::query())->whereIn('property_id', $flexibleIds)->where('status', 'confirmed')
            ->where('check_in', '<=', $to->toDateString())->where('check_out', '>', $from->toDateString())
            ->get(['property_id', 'check_in', 'check_out']);

        $units = [];
        foreach ($this->homes->whereNull('deleted_at') as $home) {
            if ($home->let_type === 'rooms') {
                foreach ($home->rooms as $room) {
                    $units[] = ['home' => $home, 'room' => $room, 'name' => $home->name.', '.$room->name, 'rent' => (int) $room->rent_pcm,
                        'tenancies' => $tenancies->where('room_id', $room->id), 'stays' => collect(),
                        'since' => $since($room->created_at, $firstLet->where('room_id', $room->id)->min('first_on'))];
                }
            } elseif ($home->let_type === 'whole') {
                $units[] = ['home' => $home, 'room' => null, 'name' => $home->name, 'rent' => (int) $home->rent_pcm,
                    'tenancies' => $tenancies->where('property_id', $home->id)->whereNull('room_id'),
                    'stays' => $guestStays->where('property_id', $home->id),
                    'since' => $since($home->created_at, $firstLet->where('property_id', $home->id)->whereNull('room_id')->min('first_on'))];
            }
        }
        $monthlyDays = [];   // flexible homes: days let by the month, when short stays can't be booked

        $rows = [];
        $lost = 0;
        $occupiedTotal = 0;
        $unitDays = 0;
        foreach ($units as $unit) {
            $unitFrom = $unit['since'] ? $unit['since']->max($from) : $from;
            if ($unitFrom->gt($to)) {
                continue;               // added after this period
            }
            $span = (int) $unitFrom->diffInDays($to) + 1;
            $unitDays += $span;

            $taken = [];
            foreach ($unit['tenancies'] as $t) {
                $start = CarbonImmutable::parse($t->starts_on)->max($unitFrom);
                $end = ($t->ends_on ? CarbonImmutable::parse($t->ends_on) : $to)->min($to);
                for ($d = $start; $d->lte($end); $d = $d->addDay()) {
                    $taken[$d->toDateString()] = true;
                }
            }
            if ($unit['home']->isFlexible()) {
                $monthlyDays[$unit['home']->id] = count($taken);
            }
            foreach ($unit['stays'] as $b) {
                $out = CarbonImmutable::parse($b->check_out);
                for ($d = CarbonImmutable::parse($b->check_in)->max($unitFrom); $d->lt($out) && $d->lte($to); $d = $d->addDay()) {
                    $taken[$d->toDateString()] = true;
                }
            }
            $occupied = count($taken);
            $occupiedTotal += $occupied;
            $empty = $span - $occupied;
            $unitLost = (int) round($empty * $unit['rent'] * 12 / 365);
            $lost += $unitLost;
            $rows[] = [
                'name' => $unit['name'],
                'homeId' => $unit['home']->id,
                'occupiedDays' => $occupied,
                'emptyDays' => $empty,
                'rate' => self::share($occupied, $span, 1),
                'lostRent' => $unitLost,
            ];
        }

        $homes = collect($rows)->groupBy('homeId')->map(fn (Collection $r, $id) => [
            'id' => (int) $id,
            'rate' => self::share((int) $r->sum('occupiedDays'), (int) $r->sum('occupiedDays') + (int) $r->sum('emptyDays'), 1),
        ])->values()->all();

        // Short stays: nights booked against nights in the period (for a flexible
        // home, the nights it wasn't let by the month).
        $stayHomes = $this->homes->whereNull('deleted_at')->filter(fn (Property $home) => $home->takesShortStays());
        $bookings = $this->real(Booking::query())->whereIn('property_id', $stayHomes->pluck('id'))->where('status', 'confirmed')
            ->where('check_in', '<=', $to->toDateString())->where('check_out', '>', $from->toDateString())
            ->get(['property_id', 'check_in', 'check_out', 'total_amount']);
        $booked = 0;
        $nightsAll = 0;
        $totalAll = 0;
        foreach ($bookings as $b) {
            $in = $b->check_in->max($from);
            $out = $b->check_out->min($to->addDay());
            $booked += max(0, (int) $in->diffInDays($out));
            $nights = max(1, (int) $b->check_in->diffInDays($b->check_out));
            $nightsAll += $nights;
            $totalAll += (int) $b->total_amount;
        }
        $available = 0;
        foreach ($stayHomes as $home) {
            $open = max(0, $days - ($monthlyDays[$home->id] ?? 0));
            $available += $open;
            if ($home->isFlexible()) {
                continue;   // its row above counts the guests' nights as well as the tenants'
            }
            $homeBooked = 0;
            foreach ($bookings->where('property_id', $home->id) as $b) {
                $homeBooked += max(0, (int) $b->check_in->max($from)->diffInDays($b->check_out->min($to->addDay())));
            }
            $homes[] = ['id' => $home->id, 'rate' => self::share($homeBooked, $open, 1)];
        }

        return [
            'rate' => $unitDays ? self::share($occupiedTotal, $unitDays, 1) : null,
            'vacancy' => $unitDays ? round(100 - self::share($occupiedTotal, $unitDays, 1), 1) : null,
            'lostRent' => $lost,
            'units' => collect($rows)->sortBy('rate')->values()->all(),
            'homes' => $homes,
            'nights' => [
                'booked' => $booked,
                'available' => $available,
                'rate' => $available ? self::share($booked, $available, 1) : null,
                'nightly' => $nightsAll ? (int) round($totalAll / $nightsAll) : null,
            ],
        ];
    }

    /**
     * The next six months: rent from the tenancies in place, short stays
     * already booked, and what empty rooms would add if they were let.
     */
    private function forecast(): array
    {
        $start = CarbonImmutable::today()->startOfMonth()->addMonthNoOverflow();
        $end = $start->addMonthsNoOverflow(5)->endOfMonth()->startOfDay();

        $tenancies = $this->real(Tenancy::query())->whereIn('property_id', $this->homes->pluck('id'))
            ->whereIn('status', ['upcoming', 'active', 'ending'])
            ->where('starts_on', '<=', $end->toDateString())
            ->where(fn ($q) => $q->whereNull('ends_on')->orWhere('ends_on', '>=', $start->toDateString()))
            ->get(['property_id', 'room_id', 'starts_on', 'ends_on', 'rent_amount', 'rent_frequency']);
        $bookings = $this->real(Booking::query())->whereIn('property_id', $this->homes->pluck('id'))->where('status', 'confirmed')
            ->whereBetween('check_in', [$start->toDateString(), $end->toDateString()])->get(['check_in', 'total_amount', 'payout_amount']);

        $units = [];
        foreach ($this->homes->whereNull('deleted_at')->where('status', '!=', 'archived') as $home) {
            if ($home->let_type === 'rooms') {
                foreach ($home->rooms as $room) {
                    $units[] = ['rent' => (int) $room->rent_pcm, 'tenancies' => $tenancies->where('room_id', $room->id)];
                }
            } elseif ($home->let_type === 'whole') {
                $units[] = ['rent' => (int) $home->rent_pcm, 'tenancies' => $tenancies->where('property_id', $home->id)->whereNull('room_id')];
            }
        }

        $months = [];
        for ($month = $start; $month->lte($end); $month = $month->addMonthNoOverflow()) {
            $last = $month->endOfMonth()->startOfDay();
            $length = $month->daysInMonth;
            $rent = 0;
            $possible = 0;
            foreach ($units as $unit) {
                $covered = 0;
                foreach ($unit['tenancies'] as $t) {
                    $s = CarbonImmutable::parse($t->starts_on)->max($month);
                    $e = ($t->ends_on ? CarbonImmutable::parse($t->ends_on) : $last)->min($last);
                    if ($e->lt($s)) {
                        continue;
                    }
                    $days = (int) $s->diffInDays($e) + 1;
                    $covered += $days;
                    $monthly = $t->rent_frequency === 'weekly' ? $t->rent_amount * 52 / 12 : $t->rent_amount;
                    $rent += (int) round($monthly * $days / $length);
                }
                $possible += (int) round($unit['rent'] * max(0, $length - min($covered, $length)) / $length);
            }
            $stays = (int) $bookings->filter(fn ($b) => $b->check_in->betweenIncluded($month, $last))
                ->sum(fn ($b) => $b->payout_amount ?? $b->total_amount ?? 0);

            $months[] = ['label' => $month->format('M y'), 'long' => $month->format('F Y'), 'rent' => $rent, 'stays' => $stays, 'possible' => $possible];
        }

        return [
            'months' => $months,
            'expected' => array_sum(array_column($months, 'rent')) + array_sum(array_column($months, 'stays')),
            'possible' => array_sum(array_column($months, 'possible')),
        ];
    }

    /** Long-term lets against short stays. */
    private function lets(array $now, array $occupancy): array
    {
        $months = max(1, $this->period->days() / 30.44);
        $longUnits = count($occupancy['units']);
        $shortHomes = $this->homes->whereNull('deleted_at')->filter(fn (Property $home) => $home->takesShortStays())->count();

        return [
            'long' => [
                'label' => 'Rooms and homes let by the month',
                'income' => $now['rent'],
                'units' => $longUnits,
                'occupancy' => $occupancy['rate'],
                'perUnitMonth' => $longUnits ? (int) round($now['rent'] / $longUnits / $months) : null,
            ],
            'short' => [
                'label' => 'Short stays',
                'income' => $now['stays'],
                'units' => $shortHomes,
                'occupancy' => $occupancy['nights']['rate'],
                'perUnitMonth' => $shortHomes ? (int) round($now['stays'] / $shortHomes / $months) : null,
                'nightly' => $occupancy['nights']['nightly'],
            ],
        ];
    }
}
