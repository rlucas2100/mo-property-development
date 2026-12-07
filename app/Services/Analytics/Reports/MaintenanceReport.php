<?php

namespace App\Services\Analytics\Reports;

use App\Models\Contact;
use App\Models\Expense;
use App\Models\Issue;
use App\Models\Property;
use App\Services\Analytics\Period;
use App\Support\Catalog;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/** Section 4: repairs and complaints, how quickly they are dealt with, who fixes them and what they cost. */
class MaintenanceReport extends Report
{
    public function __construct(Period $period, ?int $propertyId, bool $withSample, private bool $canSeeMoney)
    {
        parent::__construct($period, $propertyId, $withSample);
    }

    public function build(): array
    {
        [$start, $end] = $this->period->times();
        $previous = $this->period->previous();

        $reported = $this->issues()->whereBetween('reported_at', [$start, $end])->get();
        $fixed = $this->issues()->whereBetween('resolved_at', [$start, $end])->get();
        $reportedBefore = $this->issues()->whereBetween('reported_at', $previous->times())->count();
        $fixedBefore = $this->issues()->whereBetween('resolved_at', $previous->times())->get();
        $open = $this->issues()->open()->with('property:id,name')->orderBy('reported_at')->get();

        $response = $this->responseHours($reported);
        $responseBefore = $this->responseHours($this->issues()->whereBetween('reported_at', $previous->times())->get());
        $fixDays = $this->fixDays($fixed);
        $fixDaysBefore = $this->fixDays($fixedBefore);
        $onTime = $this->onTime($reported);

        return [
            'cards' => [
                $this->card('open', 'Open now', $open->count(), null, 'number', $open->where('priority', 'emergency')->count() ? $open->where('priority', 'emergency')->count().' of them are emergencies.' : 'Repairs and complaints not yet finished.', false),
                $this->card('reported', 'Reported', $reported->count(), $reportedBefore, 'number', 'New repairs and complaints in this period.', false),
                $this->card('fixed', 'Finished', $fixed->count(), $fixedBefore->count(), 'number', 'Marked fixed or closed in this period.'),
                $this->card('response', 'Average time to reply', $response, $responseBefore, 'hours', 'From being reported to being acknowledged.', false),
                $this->card('fix', 'Average time to fix', $fixDays, $fixDaysBefore, 'days', 'From being reported to being finished.', false),
                $this->card('onTime', 'Replied to on time', $onTime, $this->onTime($this->issues()->whereBetween('reported_at', $previous->times())->get()), 'percent', 'Within the target for its priority (Settings).'),
            ],
            'kinds' => collect(Catalog::ISSUE_KINDS)->map(fn ($label, $kind) => [
                'key' => $kind,
                'label' => $label,
                'reported' => $reported->where('kind', $kind)->count(),
                'fixed' => $fixed->where('kind', $kind)->count(),
                'open' => $open->where('kind', $kind)->count(),
            ])->values()->all(),
            'priorities' => $this->priorities($reported, $fixed),
            'categories' => $this->categories($reported),
            'trend' => $this->trend(),
            'contractors' => $this->contractors(),
            'costs' => $this->canSeeMoney ? $this->costs() : null,
            'oldest' => $open->take(6)->map(fn (Issue $i) => [
                'title' => $i->title,
                'home' => $i->property?->name,
                'priority' => Catalog::label(Catalog::PRIORITIES, $i->priority),
                'days' => (int) $i->reported_at->diffInDays(now()),
                'late' => $i->respond_by && ! $i->acknowledged_at && $i->respond_by->isPast(),
                'url' => route('admin.issues.show', $i),
            ])->values()->all(),
        ];
    }

    private function issues()
    {
        return $this->real(Issue::query())->when($this->propertyId, fn ($q) => $q->where('property_id', $this->propertyId));
    }

    private function responseHours(Collection $issues): ?float
    {
        $hours = $issues->filter(fn (Issue $i) => $i->acknowledged_at)
            ->map(fn (Issue $i) => max(0, $i->reported_at->diffInMinutes($i->acknowledged_at)) / 60);

        return $hours->isEmpty() ? null : round($hours->avg(), 1);
    }

    private function fixDays(Collection $issues): ?float
    {
        $days = $issues->filter(fn (Issue $i) => $i->resolved_at)
            ->map(fn (Issue $i) => max(0, $i->reported_at->diffInMinutes($i->resolved_at)) / 1440);

        return $days->isEmpty() ? null : round($days->avg(), 1);
    }

    /** Share replied to within the target time (not yet replied and past the target counts as late). */
    private function onTime(Collection $issues): ?float
    {
        $judged = $issues->filter(fn (Issue $i) => $i->respond_by && ($i->acknowledged_at || $i->respond_by->isPast()));
        if ($judged->isEmpty()) {
            return null;
        }

        return self::share($judged->filter(fn (Issue $i) => $i->acknowledged_at && $i->acknowledged_at->lte($i->respond_by))->count(), $judged->count(), 1);
    }

    private function priorities(Collection $reported, Collection $fixed): array
    {
        $targets = (array) setting('response_targets');

        return collect(Catalog::PRIORITIES)->map(fn ($p, $key) => [
            'key' => $key,
            'label' => $p['label'],
            'target' => (int) ($targets[$key] ?? 0),
            'reported' => $reported->where('priority', $key)->count(),
            'response' => $this->responseHours($reported->where('priority', $key)),
            'fix' => $this->fixDays($fixed->where('priority', $key)),
            'onTime' => $this->onTime($reported->where('priority', $key)),
        ])->filter(fn ($row) => $row['reported'] > 0 || $row['fix'] !== null)->values()->all();
    }

    private function categories(Collection $reported): array
    {
        return $reported->groupBy(fn (Issue $i) => $i->kind.':'.$i->category)
            ->map(function (Collection $rows, string $key) {
                [$kind, $category] = explode(':', $key, 2);
                $list = $kind === 'complaint' ? Catalog::COMPLAINT_CATEGORIES : Catalog::REPAIR_CATEGORIES;

                return [
                    'key' => $key,
                    'kind' => $kind,
                    'label' => Catalog::label($list, $category) ?: 'Something else',
                    'count' => $rows->count(),
                    'cost' => $this->canSeeMoney ? (int) $rows->sum(fn (Issue $i) => $i->cost_final ?? 0) : null,
                ];
            })->sortByDesc('count')->take(10)->values()->all();
    }

    /** Reported against finished, over time. */
    private function trend(): array
    {
        $buckets = $this->period->buckets();
        $reported = [];
        $fixed = [];
        $key = fn (CarbonImmutable $at) => $this->period->unit() === 'hour' ? $at->format('H') : $this->period->bucketKey($at->startOfDay());

        foreach ($this->issues()->whereBetween('reported_at', $this->period->times())->pluck('reported_at') as $at) {
            $reported[$key($at)] = ($reported[$key($at)] ?? 0) + 1;
        }
        foreach ($this->issues()->whereBetween('resolved_at', $this->period->times())->pluck('resolved_at') as $at) {
            $fixed[$key($at)] = ($fixed[$key($at)] ?? 0) + 1;
        }

        return [
            'labels' => array_column($buckets, 'label'),
            'long' => array_column($buckets, 'long'),
            'reported' => $this->series($reported),
            'fixed' => $this->series($fixed),
        ];
    }

    /** Each tradesperson's jobs, speed and cost in the period. */
    private function contractors(): array
    {
        [$start, $end] = $this->period->times();
        $jobs = $this->issues()->whereNotNull('contact_id')
            ->where(fn ($q) => $q->whereBetween('reported_at', [$start, $end])->orWhereBetween('resolved_at', [$start, $end]))
            ->get(['id', 'contact_id', 'reported_at', 'acknowledged_at', 'resolved_at', 'respond_by', 'status']);

        $spend = $this->canSeeMoney
            ? $this->real(Expense::query())->whereNotNull('contact_id')->whereNotNull('paid_on')
                ->whereBetween('paid_on', $this->period->dates())
                ->when($this->propertyId, fn ($q) => $q->where('property_id', $this->propertyId))
                ->selectRaw('contact_id, SUM(amount) as total, COUNT(*) as bills')->groupBy('contact_id')->get()->keyBy('contact_id')
            : collect();

        $ids = $jobs->pluck('contact_id')->merge($spend->keys())->unique()->filter();
        $contacts = Contact::query()->whereIn('id', $ids)->get(['id', 'name', 'company', 'trade', 'kind'])->keyBy('id');

        return $ids->map(function ($id) use ($jobs, $spend, $contacts) {
            $contact = $contacts[$id] ?? null;
            $mine = $jobs->where('contact_id', $id);
            $done = $mine->filter(fn ($i) => $i->resolved_at);

            return [
                'id' => (int) $id,
                'name' => $contact ? ($contact->company ?: $contact->name) : 'Removed contact',
                'trade' => $contact?->trade ? Catalog::label(Catalog::TRADES, $contact->trade) : ($contact ? Catalog::label(Catalog::CONTACT_KINDS, $contact->kind) : null),
                'jobs' => $mine->count(),
                'finished' => $done->count(),
                'fixDays' => $this->fixDays($done),
                'onTime' => $this->onTime($mine),
                'spend' => $this->canSeeMoney ? (int) ($spend[$id]->total ?? 0) : null,
                'url' => $contact ? route('admin.contacts.index', ['q' => $contact->name]) : null,
            ];
        })->sortByDesc(fn ($row) => [$row['jobs'], $row['spend'] ?? 0])->values()->all();
    }

    /** Upkeep costs for each home, by month (last 12) and by year (last 3). */
    private function costs(): array
    {
        $today = CarbonImmutable::today();
        $monthsStart = $this->period->to->startOfMonth()->subMonthsNoOverflow(11);
        $yearsStart = CarbonImmutable::create($today->year - 2, 1, 1);
        $from = $monthsStart->min($yearsStart);

        $expenses = $this->real(Expense::query())->whereIn('category', FinanceReport::UPKEEP)->whereNotNull('paid_on')
            ->whereBetween('paid_on', [$from->toDateString(), $this->period->to->toDateString()])
            ->when($this->propertyId, fn ($q) => $q->where('property_id', $this->propertyId))
            ->get(['property_id', 'category', 'amount', 'paid_on']);
        $homes = Property::query()->withTrashed()->whereIn('id', $expenses->pluck('property_id')->filter()->unique())->pluck('name', 'id');

        $months = [];
        for ($m = $monthsStart; $m->lte($this->period->to->startOfMonth()); $m = $m->addMonthNoOverflow()) {
            $partial = $m->endOfMonth()->startOfDay()->gt($this->period->to);
            $months[] = ['key' => $m->format('Y-m'), 'label' => $m->format('M y'), 'long' => $partial ? '1 to '.$this->period->to->format('j F Y') : $m->format('F Y')];
        }

        $byHome = $expenses->groupBy(fn ($e) => $e->property_id ?? 0)->map(function (Collection $rows, $id) use ($homes, $months, $today) {
            $perMonth = $rows->groupBy(fn ($e) => $e->paid_on->format('Y-m'))->map(fn ($r) => (int) $r->sum('amount'));

            return [
                'id' => (int) $id ?: null,
                'name' => $id ? ($homes[$id] ?? 'Removed home') : 'Shared',
                'months' => array_map(fn ($m) => $perMonth[$m['key']] ?? 0, $months),
                'years' => collect([$today->year - 2, $today->year - 1, $today->year])
                    ->mapWithKeys(fn ($y) => [(string) $y => (int) $rows->filter(fn ($e) => $e->paid_on->year === $y)->sum('amount')])->all(),
                'total' => (int) $rows->filter(fn ($e) => $e->paid_on->betweenIncluded($this->period->from, $this->period->to))->sum('amount'),
            ];
        })->sortByDesc('total')->values();

        return [
            'labels' => array_column($months, 'label'),
            'long' => array_column($months, 'long'),
            'years' => [(string) ($today->year - 2), (string) ($today->year - 1), $today->year.' so far'],
            'homes' => $byHome->all(),
            'byCategory' => $expenses->filter(fn ($e) => $e->paid_on->betweenIncluded($this->period->from, $this->period->to))
                ->groupBy('category')->map(fn (Collection $rows, string $category) => [
                    'label' => Catalog::label(Catalog::EXPENSE_CATEGORIES, $category),
                    'amount' => (int) $rows->sum('amount'),
                ])->sortByDesc('amount')->values()->all(),
        ];
    }
}
