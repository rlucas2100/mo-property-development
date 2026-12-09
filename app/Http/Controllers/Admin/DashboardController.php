<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\DailyDigest;
use App\Models\Activity;
use App\Models\Booking;
use App\Models\Charge;
use App\Models\Expense;
use App\Models\Issue;
use App\Models\Message;
use App\Models\Payment;
use App\Models\Property;
use App\Models\Room;
use App\Models\Tenancy;
use App\Services\Automation;
use App\Services\ComplianceBoard;
use App\Services\RentLedger;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request, RentLedger $ledger, ComplianceBoard $compliance, Automation $automation): Response
    {
        $user = $request->user();
        $now = now();
        $today = CarbonImmutable::today();
        $monthStart = $today->startOfMonth();
        $canMoney = $user->can('view money');

        $tenancies = Tenancy::query()->current()->with(['tenant', 'property', 'room', 'charges', 'payments'])->get();
        $arrears = $tenancies->map(fn (Tenancy $t) => ['tenancy' => $t, 'position' => $ledger->position($t, $today)])
            ->filter(fn ($row) => $row['position']['balance'] > 0 && $row['position']['days_overdue'] > 0);

        $roomTotal = Room::query()->whereHas('property', fn ($q) => $q->where('let_type', 'rooms')->where('status', '!=', 'archived'))->count();
        $roomsLet = $tenancies->whereNotNull('room_id')->filter(fn ($t) => $t->property?->letsRooms())->pluck('room_id')->unique()->count();
        $wholeTotal = Property::query()->where('let_type', 'whole')->where('status', '!=', 'archived')->count();
        $wholeLet = $tenancies->whereNull('room_id')->filter(fn ($t) => $t->property?->let_type === 'whole')->pluck('property_id')->unique()->count();

        $nextStay = Booking::query()->with('property:id,name')->where('status', 'confirmed')->whereDate('check_in', '>=', $today)->orderBy('check_in')->first();
        $nightsThisMonth = Booking::query()->let()->whereDate('check_in', '<=', $today->endOfMonth())->whereDate('check_out', '>', $monthStart)->get()
            ->sum(function (Booking $b) use ($monthStart, $today) {
                $from = $b->check_in->max($monthStart);
                $to = $b->check_out->min($today->endOfMonth()->addDay()->startOfDay());

                return max(0, (int) $from->diffInDays($to));
            });

        $stats = [
            'occupancy' => ['roomsLet' => $roomsLet, 'rooms' => $roomTotal, 'homesLet' => $wholeLet, 'homes' => $wholeTotal],
            'repairs' => [
                'open' => Issue::query()->open()->where('kind', 'repair')->count(),
                'urgent' => Issue::query()->open()->whereIn('priority', ['emergency', 'urgent'])->count(),
                'complaints' => Issue::query()->open()->where('kind', 'complaint')->count(),
            ],
            'messages' => Message::query()->where('status', 'new')->count(),
            'certificates' => $compliance->totals(Property::query()->where('status', '!=', 'archived')->get())['counts'],
            'stays' => [
                'next' => $nextStay ? ['date' => $nextStay->check_in->toDateString(), 'home' => $nextStay->property?->name, 'guest' => $nextStay->guest_name, 'url' => route('admin.bookings.edit', $nextStay)] : null,
                'nightsThisMonth' => $nightsThisMonth,
            ],
        ];

        if ($canMoney) {
            $stats['money'] = [
                'dueThisMonth' => (int) Charge::query()->whereIn('tenancy_id', $tenancies->pluck('id'))->whereBetween('due_on', [$monthStart->toDateString(), $today->endOfMonth()->toDateString()])->sum('amount'),
                'receivedThisMonth' => (int) Payment::query()->whereBetween('paid_on', [$monthStart->toDateString(), $today->toDateString()])->sum('amount'),
                'arrears' => (int) $arrears->sum(fn ($row) => $row['position']['balance']),
                'arrearsCount' => $arrears->count(),
                'costsThisMonth' => (int) Expense::query()->whereBetween('paid_on', [$monthStart->toDateString(), $today->toDateString()])->sum('amount'),
            ];
        }

        $hour = $now->hour;

        return Inertia::render('admin/Dashboard', [
            'greeting' => ($hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening')).', '.$user->firstName(),
            'date' => $today->format('l j F Y'),
            'digest' => DailyDigest::gather($today),
            'stats' => $stats,
            'chart' => $canMoney ? $this->monthly($today) : null,
            'arrears' => $canMoney ? $arrears->sortByDesc(fn ($row) => $row['position']['balance'])->take(6)->map(fn ($row) => [
                'id' => $row['tenancy']->id,
                'name' => $row['tenancy']->tenant?->fullName(),
                'place' => $row['tenancy']->placeName(),
                'balance' => $row['position']['balance'],
                'balanceLabel' => Money::format($row['position']['balance']),
                'days' => $row['position']['days_overdue'],
                'url' => route('admin.tenancies.show', $row['tenancy']),
            ])->values() : [],
            'activity' => Activity::query()->with('user:id,name')->latest('created_at')->latest('id')->limit(8)->get()->map(fn (Activity $a) => [
                'id' => $a->id,
                'action' => $a->action,
                'description' => $a->description,
                'who' => $a->user?->name,
                'at' => $a->created_at?->toIso8601String(),
            ]),
            'automation' => $automation->lastRuns(),
        ]);
    }

    /** Money in and out for each of the last 12 months, for the chart. */
    private function monthly(CarbonImmutable $today): array
    {
        $start = $today->startOfMonth()->subMonths(11);
        $months = collect(range(0, 11))->map(fn ($i) => $start->addMonths($i));

        $income = Payment::query()->whereDate('paid_on', '>=', $start)->get(['amount', 'paid_on'])
            ->groupBy(fn (Payment $p) => $p->paid_on->format('Y-m'))->map->sum('amount');
        $costs = Expense::query()->whereNotNull('paid_on')->whereDate('paid_on', '>=', $start)->get(['amount', 'paid_on'])
            ->groupBy(fn (Expense $e) => $e->paid_on->format('Y-m'))->map->sum('amount');

        return $months->map(fn (CarbonImmutable $m) => [
            'month' => $m->format('Y-m'),
            'label' => $m->format('M'),
            'long' => $m->format('F Y'),
            'income' => (int) ($income[$m->format('Y-m')] ?? 0),
            'costs' => (int) ($costs[$m->format('Y-m')] ?? 0),
        ])->values()->all();
    }
}
