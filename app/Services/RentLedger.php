<?php

namespace App\Services;

use App\Models\Charge;
use App\Models\Tenancy;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Rent owed and paid, per tenancy.
 *
 * Rent charges are made automatically for every period (monthly on the due
 * day, or weekly on the due weekday), a week before they fall due. A first or
 * last part-period is charged by the day. Making them is safe to repeat:
 * a period is never charged twice (unique tenancy + kind + period start).
 */
class RentLedger
{
    /** Make any missing rent charges up to $until (default: a week from today). */
    public function generate(Tenancy $tenancy, ?CarbonImmutable $until = null): int
    {
        if ($tenancy->status === 'ended' && $tenancy->ends_on === null) {
            return 0;
        }

        $until ??= CarbonImmutable::today()->addDays(7);
        $made = 0;

        foreach ($this->periods($tenancy, $until) as [$start, $end, $amount]) {
            $made += Charge::query()->insertOrIgnore([
                'tenancy_id' => $tenancy->id,
                'kind' => 'rent',
                'description' => 'Rent '.$start->format('j M').' to '.$end->format('j M Y'),
                'period_start' => $start->toDateString(),
                'period_end' => $end->toDateString(),
                'due_on' => $start->toDateString(),
                'amount' => $amount,
                'is_sample' => $tenancy->is_sample,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return $made;
    }

    /**
     * The rent periods from the start of the tenancy up to $until.
     *
     * @return list<array{0: CarbonImmutable, 1: CarbonImmutable, 2: int}>
     */
    public function periods(Tenancy $tenancy, CarbonImmutable $until): array
    {
        $start = CarbonImmutable::parse($tenancy->starts_on);
        $end = $tenancy->ends_on ? CarbonImmutable::parse($tenancy->ends_on) : null;
        $weekly = $tenancy->rent_frequency === 'weekly';
        $rent = (int) $tenancy->rent_amount;
        $daily = $weekly ? $rent / 7 : $rent * 12 / 365;

        $periods = [];
        $first = $this->firstDueOnOrAfter($tenancy, $start);

        // A part-period before the first due day, charged by the day.
        if ($first->gt($start)) {
            $periodEnd = $first->subDay();
            if ($end && $end->lt($periodEnd)) {
                $periodEnd = $end;
            }
            $periods[] = [$start, $periodEnd, (int) round($daily * ($start->diffInDays($periodEnd) + 1))];
        }

        $cursor = $first;
        $guard = 0;
        while ($cursor->lte($until) && (! $end || $cursor->lte($end)) && $guard++ < 600) {
            $next = $weekly ? $cursor->addWeek() : $this->nextMonthly($tenancy, $cursor);
            $periodEnd = $next->subDay();
            $amount = $rent;

            if ($end && $end->lt($periodEnd)) {
                $periodEnd = $end;
                $amount = (int) round($daily * ($cursor->diffInDays($periodEnd) + 1));
            }

            $periods[] = [$cursor, $periodEnd, $amount];
            $cursor = $next;
        }

        return $periods;
    }

    private function firstDueOnOrAfter(Tenancy $tenancy, CarbonImmutable $date): CarbonImmutable
    {
        if ($tenancy->rent_frequency === 'weekly') {
            $weekday = max(1, min(7, (int) $tenancy->rent_due_day));    // Monday = 1

            return $date->dayOfWeekIso === $weekday ? $date : $date->next($weekday === 7 ? 0 : $weekday);
        }

        $day = max(1, min(28, (int) $tenancy->rent_due_day));
        $candidate = $date->setDay($day);

        return $candidate->lt($date) ? $candidate->addMonthNoOverflow()->setDay($day) : $candidate;
    }

    private function nextMonthly(Tenancy $tenancy, CarbonImmutable $from): CarbonImmutable
    {
        $day = max(1, min(28, (int) $tenancy->rent_due_day));

        return $from->startOfMonth()->addMonth()->setDay($day);
    }

    /**
     * Where a tenancy stands today.
     *
     * @return array{owed: int, paid: int, balance: int, overdue_since: ?string, days_overdue: int, months_behind: float, next_due: ?array}
     */
    public function position(Tenancy $tenancy, ?CarbonImmutable $today = null): array
    {
        $today ??= CarbonImmutable::today();
        $charges = $tenancy->relationLoaded('charges') ? $tenancy->charges : $tenancy->charges()->get();
        $payments = $tenancy->relationLoaded('payments') ? $tenancy->payments : $tenancy->payments()->get();

        $dueCharges = $charges->filter(fn (Charge $c) => $c->due_on->lte($today))->sortBy('due_on');
        $owed = (int) $dueCharges->sum('amount');
        $paid = (int) $payments->sum('amount');
        $balance = $owed - $paid;

        // The oldest charge not yet covered (payments are counted against the oldest first).
        $overdueSince = null;
        $left = $paid;
        foreach ($dueCharges as $charge) {
            if ($left >= $charge->amount) {
                $left -= $charge->amount;

                continue;
            }
            $overdueSince = $charge->due_on;
            break;
        }

        $next = $charges->filter(fn (Charge $c) => $c->due_on->gt($today))->sortBy('due_on')->first();
        $period = $tenancy->rent_frequency === 'weekly' ? $tenancy->rent_amount * 52 / 12 : $tenancy->rent_amount;

        return [
            'owed' => $owed,
            'paid' => $paid,
            'balance' => $balance,
            'overdue_since' => $balance > 0 ? $overdueSince?->toDateString() : null,
            'days_overdue' => $balance > 0 && $overdueSince ? (int) $overdueSince->diffInDays($today) : 0,
            'months_behind' => $balance > 0 && $period > 0 ? round($balance / $period, 1) : 0.0,
            'next_due' => $next ? ['date' => $next->due_on->toDateString(), 'amount' => $next->amount] : null,
        ];
    }

    /**
     * Every charge and payment in date order with a running balance (positive = owed).
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function statement(Tenancy $tenancy): Collection
    {
        $lines = collect();

        foreach ($tenancy->charges()->get() as $charge) {
            $lines->push([
                'type' => 'charge',
                'id' => $charge->id,
                'date' => $charge->due_on->toDateString(),
                'description' => $charge->description,
                'kind' => $charge->kind,
                'charge' => $charge->amount,
                'payment' => null,
                'future' => $charge->due_on->isFuture(),
            ]);
        }
        foreach ($tenancy->payments()->get() as $payment) {
            $lines->push([
                'type' => 'payment',
                'id' => $payment->id,
                'date' => $payment->paid_on->toDateString(),
                'description' => 'Payment received'.($payment->reference ? ' ('.$payment->reference.')' : ''),
                'kind' => $payment->method,
                'charge' => null,
                'payment' => $payment->amount,
                'future' => false,
            ]);
        }

        $running = 0;

        return $lines->sortBy([['date', 'asc'], ['type', 'asc']])->values()->map(function (array $line) use (&$running) {
            if (! $line['future']) {
                $running += ($line['charge'] ?? 0) - ($line['payment'] ?? 0);
            }
            $line['balance'] = $running;

            return $line;
        });
    }
}
