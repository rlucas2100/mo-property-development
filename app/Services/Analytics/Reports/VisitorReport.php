<?php

namespace App\Services\Analytics\Reports;

use App\Models\AnalyticsDailyStatistic;
use App\Models\ConversionEvent;
use App\Models\CookiePreference;
use App\Models\PropertyStatistic;
use App\Services\Analytics\GeoLocator;
use App\Services\Analytics\Labels;
use App\Services\Analytics\Period;
use App\Services\Analytics\SitePages;
use App\Services\Analytics\Traffic;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** Section 1: who visited, from where, on what, when, and which pages. */
class VisitorReport extends Report
{
    public function __construct(Period $period, ?int $propertyId, bool $withSample, private SitePages $pages, private string $ownHost)
    {
        parent::__construct($period, $propertyId, $withSample);
    }

    public function build(): array
    {
        $now = $this->totals($this->period);
        $before = $this->totals($this->period->previous());
        $home = $this->propertyId !== null;

        $visitsLabel = $home ? 'Visitors' : 'Visits';
        $cards = [
            $this->card('views', $home ? 'Views of this home' : 'Page views', $now['views'], $before['views'], 'number', $home ? 'Times its pages were opened.' : 'Pages opened by people who agreed to statistics.'),
            $this->card('visits', $visitsLabel, $now['visits'], $before['visits'], 'number', $home ? 'People who looked at it, counted once a day.' : 'Times someone came to the website.'),
            $this->card('time', $home ? 'Average time on its pages' : 'Average time per visit', $now['time'], $before['time'], 'duration', 'How long people spent reading.'),
            $this->card('enquiries', 'Enquiries', $now['enquiries'], $before['enquiries'], 'number', 'From the enquiry form, from everyone (not only people who agreed to statistics).'),
            $this->card('rate', 'Enquiries per 100 '.strtolower($visitsLabel), $now['rate'], $before['rate'], 'decimal', 'A rough guide: some people enquire without agreeing to statistics.'),
        ];

        $hours = $this->hours();

        return [
            'cards' => $cards,
            'series' => $this->trend(),
            'pages' => $this->topPages(),
            'leastPages' => $this->leastPages(),
            'landing' => $this->breakdown('landing', 10, fn ($key) => $this->pages->label($key)),
            'channels' => $this->breakdown('channel', 10, fn ($key) => Traffic::label($key ?: null)),
            // Only visits that came from another website: typed-in visits are already under "How people found the website".
            'referrers' => $this->breakdown('referrer', 10, fn ($key) => $key, fn ($key) => Traffic::label(Traffic::classify('https://'.$key, $this->ownHost)['channel']), skipBlank: true),
            'devices' => $this->breakdown('device', 5, fn ($key) => Labels::device($key)),
            'systems' => $this->breakdown('os', 8, fn ($key) => $key ?: 'Not known'),
            'browsers' => $this->breakdown('browser', 8, fn ($key) => $key ?: 'Not known'),
            'countries' => $this->breakdown('country', 12, fn ($key) => Labels::country($key ?: null)),
            'regions' => $this->breakdown('region', 10, fn ($key) => Labels::place($key)),
            'cities' => $this->cities(),
            'heatmap' => $hours['heatmap'],
            'weekdays' => $hours['weekdays'],
            'peak' => $hours['peak'],
            'engagement' => [
                'perVisit' => $now['time'],
                'perPage' => $now['perPage'],
            ],
            'consent' => $this->consent(),
            'geoip' => GeoLocator::available(),
            'scopeNote' => $home ? 'Sources, devices, places and times are for the whole website.' : null,
        ];
    }

    /** @return array{views: int, visits: int, time: int, perPage: int, enquiries: int, rate: ?float} */
    private function totals(Period $period): array
    {
        if ($this->propertyId !== null) {
            $row = $this->real(PropertyStatistic::query())->where('property_id', $this->propertyId)
                ->whereBetween('date', $period->dates())
                ->selectRaw('SUM(views) as views, SUM(visitors) as visits, SUM(engaged_seconds) as secs, SUM(engagements) as engagements')->first();
            $visits = (int) $row?->visits;
            $secs = (int) $row?->secs;
            $perPage = (int) $row?->engagements ? (int) round($secs / $row->engagements) : 0;
            $time = $perPage;
        } else {
            $row = $this->daily('total', $period)
                ->selectRaw('SUM(views) as views, SUM(sessions) as visits, SUM(engaged_seconds) as secs, SUM(engagements) as engagements')->first();
            $visits = (int) $row?->visits;
            $secs = (int) $row?->secs;
            $time = $visits ? (int) round($secs / $visits) : 0;
            $perPage = (int) $row?->engagements ? (int) round($secs / $row->engagements) : 0;
        }

        $enquiries = $this->real(ConversionEvent::query())->where('stage', 'enquiry')
            ->when($this->propertyId, fn ($q) => $q->where('property_id', $this->propertyId))
            ->whereBetween('occurred_at', $period->times())->count();

        return [
            'views' => (int) $row?->views,
            'visits' => $visits,
            'time' => $time,
            'perPage' => $perPage,
            'enquiries' => $enquiries,
            'rate' => $visits ? round($enquiries / $visits * 100, 1) : null,
        ];
    }

    /** Views and visits for each slot of the chart, with the period before for comparison. */
    private function trend(): array
    {
        $current = $this->bucketed($this->period);
        $previous = $this->bucketed($this->period->previous());
        $buckets = $this->period->buckets();

        return [
            'labels' => array_column($buckets, 'label'),
            'long' => array_column($buckets, 'long'),
            'views' => array_values($current['views']),
            'visits' => array_values($current['visits']),
            'previousVisits' => array_slice(array_pad(array_values($previous['visits']), count($buckets), 0), 0, count($buckets)),
            'unit' => $this->period->unit(),
        ];
    }

    /** @return array{views: array<string, int>, visits: array<string, int>} */
    private function bucketed(Period $period): array
    {
        $views = [];
        $visits = [];
        foreach ($period->buckets() as $b) {
            $views[$b['key']] = 0;
            $visits[$b['key']] = 0;
        }

        if ($period->unit() === 'hour') {
            foreach ($this->daily('hour', $period)->get(['key', 'views', 'sessions']) as $row) {
                $views[$row->key] = ($views[$row->key] ?? 0) + $row->views;
                $visits[$row->key] = ($visits[$row->key] ?? 0) + $row->sessions;
            }

            return compact('views', 'visits');
        }

        $rows = $this->propertyId !== null
            ? $this->real(PropertyStatistic::query())->where('property_id', $this->propertyId)->whereBetween('date', $period->dates())
                ->selectRaw('date, SUM(views) as views, SUM(visitors) as sessions')->groupBy('date')->get()
            : $this->daily('total', $period)->get(['date', 'views', 'sessions']);

        foreach ($rows as $row) {
            $key = $period->bucketKey(CarbonImmutable::parse($row->date));
            if (array_key_exists($key, $views)) {
                $views[$key] += (int) $row->views;
                $visits[$key] += (int) $row->sessions;
            }
        }

        return compact('views', 'visits');
    }

    /** @return list<array<string, mixed>> */
    private function topPages(): array
    {
        $rows = $this->daily('page')
            ->selectRaw('`key`, SUM(views) as views, SUM(visitors) as visitors, SUM(engaged_seconds) as secs, SUM(engagements) as engagements')
            ->groupBy('key')->orderByDesc('views')->limit(40)->get();

        // "/mohit/homes/x" and "/mohit/homes/x/" are the same page.
        return $rows->groupBy(fn ($r) => SitePages::path((string) $r->key))
            ->map(fn (Collection $group, string $path) => [
                'path' => $path,
                'label' => $this->pages->label($path),
                'views' => (int) $group->sum('views'),
                'visitors' => (int) $group->sum('visitors'),
                'avgSeconds' => $group->sum('engagements') ? (int) round($group->sum('secs') / $group->sum('engagements')) : null,
            ])->sortByDesc('views')->take(12)->values()->all();
    }

    /** Listings, rooms and area guides with the fewest views (including none at all). */
    private function leastPages(): array
    {
        $views = $this->daily('page')->selectRaw('`key`, SUM(views) as views')->groupBy('key')->pluck('views', 'key')
            ->mapWithKeys(fn ($v, $k) => [SitePages::path((string) $k) => (int) $v]);

        return collect($this->pages->all())
            ->filter(fn ($page) => in_array($page['kind'], ['home', 'room', 'area'], true))
            ->filter(fn ($page) => $this->propertyId === null || $page['property_id'] === $this->propertyId)
            ->map(fn ($page, $path) => ['path' => $path, 'label' => $page['label'], 'kind' => $page['kind'], 'views' => $views[$path] ?? 0])
            ->sortBy('views')->take(6)->values()->all();
    }

    /**
     * Visits split by one thing (source, device, country...), biggest first.
     *
     * @return list<array<string, mixed>>
     */
    private function breakdown(string $dimension, int $limit, callable $label, ?callable $extra = null, bool $skipBlank = false): array
    {
        $rows = $this->daily($dimension)
            ->when($skipBlank, fn ($q) => $q->whereNotNull('key')->where('key', '!=', ''))
            ->selectRaw('`key`, SUM(sessions) as visits, SUM(views) as views')
            ->groupBy('key')->orderByDesc('visits')->get();
        $total = (int) $rows->sum('visits');

        $list = $rows->take($limit)->map(fn ($r) => array_filter([
            'key' => (string) $r->key,
            'label' => $label((string) $r->key),
            'visits' => (int) $r->visits,
            'views' => (int) $r->views,
            'share' => self::share((int) $r->visits, $total, 1),
            'group' => $extra ? $extra((string) $r->key) : null,
        ], fn ($v) => $v !== null))->values();

        $rest = $rows->skip($limit);
        if ($rest->isNotEmpty() && $rest->sum('visits') > 0) {
            $list->push(['key' => 'other', 'label' => 'Everything else', 'visits' => (int) $rest->sum('visits'), 'views' => (int) $rest->sum('views'), 'share' => self::share((int) $rest->sum('visits'), $total, 1)]);
        }

        return $list->all();
    }

    /** Towns for the map, to about 10 km. */
    private function cities(): array
    {
        return $this->daily('city')->whereNotNull('lat')
            ->selectRaw('`key`, SUM(sessions) as visits, MAX(lat) as lat, MAX(lng) as lng')
            ->groupBy('key')->orderByDesc('visits')->limit(40)->get()
            ->map(fn ($r) => [
                'key' => (string) $r->key,
                'label' => Labels::place((string) $r->key),
                'visits' => (int) $r->visits,
                'lat' => (float) $r->lat,
                'lng' => (float) $r->lng,
            ])->all();
    }

    /** Busiest days and hours. */
    private function hours(): array
    {
        $grid = array_fill(1, 7, array_fill(0, 24, 0));
        foreach ($this->daily('hour')->get(['date', 'key', 'views']) as $row) {
            $day = CarbonImmutable::parse($row->date)->dayOfWeekIso;
            $grid[$day][(int) $row->key] += (int) $row->views;
        }

        // Average visits on each day of the week (a month has more of some days than others).
        $count = array_fill(1, 7, 0);
        foreach (CarbonPeriod::create($this->period->from, $this->period->to) as $day) {
            $count[$day->dayOfWeekIso]++;
        }
        $byDay = array_fill(1, 7, 0);
        foreach ($this->daily('total')->get(['date', 'sessions']) as $row) {
            $byDay[CarbonImmutable::parse($row->date)->dayOfWeekIso] += (int) $row->sessions;
        }
        $weekdays = [];
        foreach (Labels::WEEKDAYS as $n => $name) {
            $weekdays[] = ['day' => $n, 'label' => $name, 'average' => $count[$n] ? round($byDay[$n] / $count[$n], 1) : 0, 'visits' => $byDay[$n]];
        }

        $hourTotals = array_fill(0, 24, 0);
        foreach ($grid as $hours) {
            foreach ($hours as $h => $v) {
                $hourTotals[$h] += $v;
            }
        }
        $busiestHour = array_sum($hourTotals) > 0 ? array_keys($hourTotals, max($hourTotals))[0] : null;
        $busiestDay = collect($weekdays)->sortByDesc('average')->first();

        return [
            'heatmap' => [
                'days' => array_values(Labels::WEEKDAYS),
                'hours' => array_map(fn ($h) => Period::hourLabel($h), range(0, 23)),
                'values' => array_values(array_map('array_values', $grid)),
                'max' => max(array_map('max', $grid)),
            ],
            'weekdays' => $weekdays,
            'peak' => [
                'hour' => $busiestHour,
                'hourLabel' => $busiestHour === null ? null : Period::hourLabel($busiestHour).' to '.Period::hourLabel(($busiestHour + 1) % 24),
                'day' => $busiestDay && $busiestDay['visits'] > 0 ? $busiestDay['label'] : null,
            ],
        ];
    }

    /** How many people said yes to statistics, so the figures can be read in context. */
    private function consent(): array
    {
        $answers = $this->real(CookiePreference::query())->whereBetween('created_at', $this->period->times())
            ->where('action', '!=', 'withdraw')->get(['analytics']);
        $yes = $answers->where('analytics', true)->count();

        return [
            'answers' => $answers->count(),
            'yes' => $yes,
            'rate' => $answers->count() ? self::share($yes, $answers->count()) : null,
        ];
    }

    private function daily(string $dimension, ?Period $period = null): Builder
    {
        return $this->real(AnalyticsDailyStatistic::query())
            ->where('dimension', $dimension)
            ->whereBetween('date', ($period ?? $this->period)->dates());
    }
}
