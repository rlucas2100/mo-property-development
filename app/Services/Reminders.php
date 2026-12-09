<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Issue;
use App\Models\Property;
use App\Models\Task;
use App\Models\Tenancy;
use App\Models\Tenant;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * Turns what the app knows into a to-do list, so nothing depends on memory:
 * certificates running out, deposits to protect, rent overdue, repairs waiting for
 * a reply, the London 90-night limit, cleaning between guests and tax deadlines.
 *
 * Every job has a key, so it is only made once. When the reason goes away (the
 * certificate is renewed, the rent is paid, the room is cleaned) the job ticks
 * itself off. Tax reminders stay until Mohit ticks them, because the app can't
 * see whether the return was sent.
 */
class Reminders
{
    /** Key prefixes whose jobs tick themselves off when the reason has gone. */
    private const SELF_CLOSING = ['cert:', 'deposit:', 'prescribed:', 'infosheet:', 'arrears:', 'reply:', 'nights:', 'clean:', 'r2r:'];

    /** The Renters' Rights Act information sheet: existing tenants needed it by this date. */
    private const INFO_SHEET_DEADLINE = '2026-05-31';

    /** @var array<string, array{title: string, details: ?string, due_on: ?string, taskable: ?Model}> */
    private array $wanted = [];

    public function __construct(
        private ComplianceBoard $compliance,
        private RentLedger $ledger,
        private ShortLetLimit $shortLets,
    ) {}

    /** @return array{created: int, closed: int, open: int} */
    public function sync(?CarbonImmutable $today = null): array
    {
        $today ??= CarbonImmutable::today();
        $this->wanted = [];

        $this->certificates();
        $this->tenancies($today);
        $this->repairs();
        $this->shortLets($today);
        $this->cleaning($today);
        $this->rightToRent($today);
        $this->tax($today);

        $created = 0;
        foreach ($this->wanted as $key => $job) {
            $task = Task::firstOrCreate(['auto_key' => $key], [
                'title' => mb_substr($job['title'], 0, 200),
                'details' => $job['details'],
                'due_on' => $job['due_on'],
                'taskable_type' => $job['taskable']?->getMorphClass(),
                'taskable_id' => $job['taskable']?->getKey(),
            ]);
            $created += $task->wasRecentlyCreated ? 1 : 0;
        }

        $closed = 0;
        Task::query()->open()->whereNotNull('auto_key')
            ->where(function ($q) {
                foreach (self::SELF_CLOSING as $prefix) {
                    $q->orWhere('auto_key', 'like', $prefix.'%');
                }
            })
            ->get(['id', 'auto_key'])
            ->reject(fn (Task $task) => isset($this->wanted[$task->auto_key]))
            ->each(function (Task $task) use (&$closed) {
                $task->forceFill(['done_at' => now()])->save();
                $closed++;
            });

        return ['created' => $created, 'closed' => $closed, 'open' => Task::query()->open()->count()];
    }

    private function want(string $key, string $title, ?CarbonImmutable $due = null, ?Model $taskable = null, ?string $details = null): void
    {
        $this->wanted[$key] = ['title' => $title, 'details' => $details, 'due_on' => $due?->toDateString(), 'taskable' => $taskable];
    }

    private function date(CarbonImmutable|string|null $date): string
    {
        return $date ? CarbonImmutable::parse($date)->format('j F Y') : '';
    }

    private function certificates(): void
    {
        $properties = Property::query()->where('status', '!=', 'archived')->get();

        foreach ($this->compliance->build($properties) as $home) {
            $property = $properties->firstWhere('id', $home['property']['id']);
            foreach ($home['items'] as $row) {
                if (! $row['required'] || ! in_array($row['state'], ['overdue', 'missing', 'due_soon'], true)) {
                    continue;
                }
                $name = $home['property']['name'];
                $key = 'cert:'.$property->id.':'.$row['type'].':'.($row['expires_on'] ?? 'missing');

                match ($row['state']) {
                    'overdue' => $this->want($key, "Renew the {$row['label']} for {$name}. It ran out on ".$this->date($row['expires_on']).'.', CarbonImmutable::parse($row['expires_on']), $property, $row['short']),
                    'missing' => $this->want($key, "Add the {$row['label']} for {$name}.", CarbonImmutable::today(), $property, $row['short']),
                    default => $this->want($key, "Renew the {$row['label']} for {$name} by ".$this->date($row['expires_on']).'.', CarbonImmutable::parse($row['expires_on'])->subWeeks(2), $property, $row['short']),
                };
            }
        }
    }

    private function tenancies(CarbonImmutable $today): void
    {
        $tenancies = Tenancy::query()->with(['tenant', 'property', 'room'])->whereIn('status', ['upcoming', 'active', 'ending'])->get();

        foreach ($tenancies as $tenancy) {
            $who = $tenancy->tenant?->first_name ?? 'the tenant';
            $where = $tenancy->placeName();

            if ($tenancy->deposit_amount && $tenancy->deposit_received_on && ! $tenancy->deposit_protected_on) {
                $this->want("deposit:{$tenancy->id}", "Protect {$who}'s deposit in a government scheme ({$where}).", $tenancy->depositDeadline(), $tenancy,
                    'It must be protected within 30 days of receiving it, or the tenant can claim up to three times the deposit.');
            }
            if ($tenancy->deposit_protected_on && ! $tenancy->prescribed_info_served_on) {
                $this->want("prescribed:{$tenancy->id}", "Give {$who} the deposit \"prescribed information\" ({$where}).", $tenancy->depositDeadline() ?? $today, $tenancy,
                    'The scheme gives you this document. Send it within 30 days of receiving the deposit.');
            }
            if (! $tenancy->info_sheet_served_on) {
                $starts = CarbonImmutable::parse($tenancy->starts_on);
                $due = $starts->greaterThan(CarbonImmutable::parse(self::INFO_SHEET_DEADLINE)) ? $starts : CarbonImmutable::parse(self::INFO_SHEET_DEADLINE);
                $this->want("infosheet:{$tenancy->id}", "Give {$who} the Renters' Rights Act information sheet ({$where}).", $due, $tenancy,
                    'New tenants get written terms before moving in. Tenants who were already living there needed the government information sheet by 31 May 2026.');
            }

            if (in_array($tenancy->status, ['active', 'ending'], true)) {
                $position = $this->ledger->position($tenancy, $today);
                if ($position['balance'] > 0 && ($position['days_overdue'] ?? 0) >= 5) {
                    $this->want("arrears:{$tenancy->id}:{$position['overdue_since']}",
                        "Chase rent: {$who} owes ".Money::format($position['balance']).' ('.$where.').',
                        $today, $tenancy,
                        'Unpaid since '.$this->date($position['overdue_since']).'. Start with a friendly message; the Guide explains the next steps.');
                }
            }
        }
    }

    private function repairs(): void
    {
        Issue::query()->with('property:id,name')
            ->where('status', 'new')
            ->whereNotNull('respond_by')
            ->where('respond_by', '<', now())
            ->get()
            ->each(fn (Issue $issue) => $this->want(
                "reply:{$issue->id}",
                "Reply about {$issue->reference}: {$issue->title}".($issue->property ? " ({$issue->property->name})" : '').'.',
                CarbonImmutable::parse($issue->respond_by),
                $issue,
                'The reply time for this priority has passed. Tell the tenant what happens next, even if the repair takes longer.',
            ));
    }

    private function shortLets(CarbonImmutable $today): void
    {
        Property::query()->where('status', '!=', 'archived')->takesShortStays()->with('area')->get()
            ->each(function (Property $property) use ($today) {
                $status = $this->shortLets->status($property, $today->year);
                if (! $status['applies'] || ! in_array($status['level'], ['close', 'over'], true)) {
                    return;
                }
                $key = "nights:{$property->id}:{$today->year}:{$status['level']}";
                $status['level'] === 'over'
                    ? $this->want($key, "{$property->name} is over London's 90-night limit for {$today->year}. Stop short stays or get planning permission.", $today, $property)
                    : $this->want($key, "{$property->name} has {$status['left']} short-stay nights left this year (London's 90-night limit).", $today, $property);
            });
    }

    private function cleaning(CarbonImmutable $today): void
    {
        Booking::query()->with('property:id,name')
            ->where('status', 'confirmed')
            ->where('cleaned', false)
            ->whereBetween('check_out', [$today->subDay()->toDateString(), $today->addWeek()->toDateString()])
            ->get()
            ->each(fn (Booking $booking) => $this->want(
                "clean:{$booking->id}",
                "Clean {$booking->property->name} after check-out on ".$this->date($booking->check_out).'.',
                CarbonImmutable::parse($booking->check_out),
                $booking,
            ));
    }

    private function rightToRent(CarbonImmutable $today): void
    {
        Tenant::query()
            ->whereNotNull('right_to_rent_expires_on')
            ->whereDate('right_to_rent_expires_on', '<=', $today->addDays(60))
            ->whereHas('tenancies', fn ($q) => $q->whereIn('status', ['upcoming', 'active', 'ending']))
            ->get()
            ->each(fn (Tenant $tenant) => $this->want(
                "r2r:{$tenant->id}:".CarbonImmutable::parse($tenant->right_to_rent_expires_on)->toDateString(),
                "Check {$tenant->first_name}'s right to rent again by ".$this->date($tenant->right_to_rent_expires_on).'.',
                CarbonImmutable::parse($tenant->right_to_rent_expires_on),
                $tenant,
                'Their permission to stay in the UK is time-limited. Do a follow-up check before it ends and keep a copy.',
            ));
    }

    private function tax(CarbonImmutable $today): void
    {
        // Self Assessment: online returns are due by 31 January.
        $january = CarbonImmutable::create($today->month === 1 ? $today->year : $today->year + 1, 1, 31);
        if ($today->greaterThanOrEqualTo($january->subDays(45)) && $today->lessThanOrEqualTo($january)) {
            $taxYear = ($january->year - 2).' to '.($january->year - 1);
            $this->want("tax:sa:{$january->year}", "Send the Self Assessment tax return for {$taxYear} by 31 January {$january->year}.", $january);
        }

        // Making Tax Digital: quarterly updates for rental income over the threshold.
        if (! setting('mtd_enabled')) {
            return;
        }
        foreach ([[8, 7], [11, 7], [2, 7], [5, 7]] as [$month, $day]) {
            foreach ([$today->year, $today->year + 1] as $year) {
                $deadline = CarbonImmutable::create($year, $month, $day);
                if ($deadline->lessThan(CarbonImmutable::create(2026, 8, 7))) {
                    continue;   // the first quarterly update under MTD was due 7 August 2026
                }
                if ($today->greaterThanOrEqualTo($deadline->subDays(21)) && $today->lessThanOrEqualTo($deadline)) {
                    $this->want('tax:mtd:'.$deadline->toDateString(), 'Send the Making Tax Digital quarterly update to HMRC by '.$this->date($deadline).'.', $deadline,
                        null, 'Use your MTD software. Money in and out for the quarter is in Money, ready to export.');
                }
            }
        }
    }
}
