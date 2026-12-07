<?php

namespace App\Services\Analytics;

use App\Models\AnalyticsDailyStatistic;
use App\Models\AnalyticsEvent;
use App\Models\ConversionEvent;
use App\Models\CookiePreference;
use App\Models\PropertyStatistic;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Adds up the raw visitor events into daily totals (by page, source, country,
 * device and so on, and per home and room). The dashboard reads the totals,
 * so it stays quick, and the raw events can be deleted after a while without
 * losing the history. Runs every hour with the other automatic jobs.
 */
class Aggregator
{
    /** Each total and the columns it is grouped by. */
    private const DIMENSIONS = [
        'page' => ['path'],
        'country' => ['country'],
        'region' => ['country', 'region'],
        'city' => ['country', 'region', 'city'],
        'device' => ['device'],
        'os' => ['os'],
        'browser' => ['browser'],
    ];

    /** Counted per visit, from the first page of each visit. */
    private const VISIT_DIMENSIONS = [
        'landing' => ['path'],
        'channel' => ['channel'],
        'referrer' => ['referrer'],
    ];

    /** The hourly job: today and yesterday (a visit can finish after midnight), then tidy up. */
    public function run(): array
    {
        $today = CarbonImmutable::today();
        $rows = $this->aggregate($today->subDay(), $today);

        $pruned = [];
        if (Cache::add('analytics:pruned:'.$today->toDateString(), true, 86400)) {
            $pruned = $this->prune();
        }

        return ['rows' => $rows] + $pruned;
    }

    /** Bring today's figures up to date, at most every few minutes (when the dashboard is opened). */
    public function refreshToday(): void
    {
        if (Cache::add('analytics:refreshed', true, 300)) {
            $today = CarbonImmutable::today();
            $this->aggregate($today, $today);
        }
    }

    /**
     * Rebuild the totals for every day in the range that still has raw events.
     * Days whose raw events have already been deleted keep their totals.
     */
    public function aggregate(CarbonImmutable $from, CarbonImmutable $to): int
    {
        $start = $from->startOfDay()->format('Y-m-d H:i:s');
        $end = $to->addDay()->startOfDay()->format('Y-m-d H:i:s');
        $date = 'SUBSTR(occurred_at, 1, 10)';

        $days = AnalyticsEvent::query()->where('occurred_at', '>=', $start)->where('occurred_at', '<', $end)
            ->selectRaw("{$date} as d, is_sample")->distinct()->get()
            ->map(fn ($r) => ['d' => (string) $r->d, 's' => (bool) $r->is_sample]);

        if ($days->isEmpty()) {
            return 0;
        }

        $daily = [];
        $range = fn () => AnalyticsEvent::query()->where('occurred_at', '>=', $start)->where('occurred_at', '<', $end);
        $counts = 'SUM(CASE WHEN type = \'page_view\' THEN 1 ELSE 0 END) as views,'
            .' COUNT(DISTINCT CASE WHEN type = \'page_view\' THEN visitor END) as visitors,'
            .' COUNT(DISTINCT CASE WHEN type = \'page_view\' THEN session END) as sessions,'
            .' SUM(CASE WHEN type = \'engagement\' THEN value ELSE 0 END) as engaged_seconds,'
            .' SUM(CASE WHEN type = \'engagement\' THEN 1 ELSE 0 END) as engagements';

        // The whole site, each day and each hour.
        foreach ($range()->selectRaw("{$date} as d, is_sample, {$counts}")->groupByRaw("{$date}, is_sample")->get() as $r) {
            $daily[] = $this->row($r, 'total', '');
        }
        $hour = 'SUBSTR(occurred_at, 12, 2)';
        foreach ($range()->selectRaw("{$date} as d, is_sample, {$hour} as k, {$counts}")->groupByRaw("{$date}, is_sample, {$hour}")->get() as $r) {
            $daily[] = $this->row($r, 'hour', (string) $r->k);
        }

        foreach (self::DIMENSIONS as $dimension => $columns) {
            $cols = implode(', ', $columns);
            $geo = $dimension === 'city' ? ', AVG(lat) as lat, AVG(lng) as lng' : '';
            $rows = $range()->selectRaw("{$date} as d, is_sample, {$cols}, {$counts}{$geo}")
                ->groupByRaw("{$date}, is_sample, {$cols}")->get();

            foreach ($rows as $r) {
                if ((int) $r->views === 0 && (int) $r->engagements === 0) {
                    continue;
                }
                $key = implode('|', array_map(fn ($c) => (string) ($r->{$c} ?? ''), $columns));
                $daily[] = $this->row($r, $dimension, trim($key, '|') === '' ? '' : $key, $dimension === 'city');
            }
        }

        $visits = 'COUNT(*) as views, COUNT(DISTINCT visitor) as visitors, COUNT(DISTINCT session) as sessions, 0 as engaged_seconds, 0 as engagements';
        foreach (self::VISIT_DIMENSIONS as $dimension => $columns) {
            $cols = implode(', ', $columns);
            $rows = $range()->where('type', 'page_view')->where('is_landing', true)
                ->selectRaw("{$date} as d, is_sample, {$cols}, {$visits}")->groupByRaw("{$date}, is_sample, {$cols}")->get();

            foreach ($rows as $r) {
                $daily[] = $this->row($r, $dimension, (string) ($r->{$columns[0]} ?? ''));
            }
        }

        $homes = $range()->whereNotNull('property_id')
            ->selectRaw("{$date} as d, is_sample, property_id, COALESCE(room_id, 0) as room,"
                .' SUM(CASE WHEN type = \'page_view\' THEN 1 ELSE 0 END) as views,'
                .' COUNT(DISTINCT CASE WHEN type = \'page_view\' THEN visitor END) as visitors,'
                .' SUM(CASE WHEN type = \'gallery\' THEN 1 ELSE 0 END) as gallery_opens,'
                .' SUM(CASE WHEN type = \'map\' THEN 1 ELSE 0 END) as map_uses,'
                .' SUM(CASE WHEN type = \'tour\' THEN 1 ELSE 0 END) as tour_opens,'
                .' SUM(CASE WHEN type = \'enquiry_start\' THEN 1 ELSE 0 END) as enquiry_starts,'
                .' SUM(CASE WHEN type = \'engagement\' THEN value ELSE 0 END) as engaged_seconds,'
                .' SUM(CASE WHEN type = \'engagement\' THEN 1 ELSE 0 END) as engagements')
            ->groupByRaw("{$date}, is_sample, property_id, COALESCE(room_id, 0)")->get()
            ->map(fn ($r) => [
                'date' => (string) $r->d,
                'property_id' => (int) $r->property_id,
                'room_id' => (int) $r->room,
                'views' => (int) $r->views,
                'visitors' => (int) $r->visitors,
                'gallery_opens' => (int) $r->gallery_opens,
                'map_uses' => (int) $r->map_uses,
                'tour_opens' => (int) $r->tour_opens,
                'enquiry_starts' => (int) $r->enquiry_starts,
                'engaged_seconds' => (int) $r->engaged_seconds,
                'engagements' => (int) $r->engagements,
                'is_sample' => (bool) $r->is_sample,
            ])->all();

        DB::transaction(function () use ($days, $daily, $homes) {
            foreach ($days->groupBy('s') as $sample => $group) {
                foreach ($group->pluck('d')->chunk(400) as $dates) {
                    AnalyticsDailyStatistic::query()->whereIn('date', $dates->all())->where('is_sample', (bool) $sample)->delete();
                    PropertyStatistic::query()->whereIn('date', $dates->all())->where('is_sample', (bool) $sample)->delete();
                }
            }
            foreach (array_chunk($daily, 1000) as $chunk) {
                AnalyticsDailyStatistic::query()->insert($chunk);
            }
            foreach (array_chunk($homes, 1000) as $chunk) {
                PropertyStatistic::query()->insert($chunk);
            }
        });

        Dashboard::flush(now: true);

        return count($daily) + count($homes);
    }

    /**
     * Delete what has been kept long enough (Admin > Settings):
     * raw visitor events first, then the daily totals and lettings steps.
     *
     * @return array<string, int>
     */
    public function prune(): array
    {
        $rawDays = self::rawDays();
        $months = self::summaryMonths();
        $rawCutoff = CarbonImmutable::today()->subDays($rawDays)->format('Y-m-d H:i:s');
        $summaryCutoff = CarbonImmutable::today()->subMonthsNoOverflow($months)->toDateString();

        // In batches, so a big backlog never holds the table for long.
        $deleted = ['events' => 0];
        do {
            $n = AnalyticsEvent::query()->where('occurred_at', '<', $rawCutoff)->limit(20000)->delete();
            $deleted['events'] += $n;
        } while ($n === 20000);

        $deleted['totals'] = AnalyticsDailyStatistic::query()->where('date', '<', $summaryCutoff)->delete()
            + PropertyStatistic::query()->where('date', '<', $summaryCutoff)->delete();
        $deleted['steps'] = ConversionEvent::query()->where('occurred_at', '<', $summaryCutoff)->delete();
        $deleted['consents'] = CookiePreference::query()->where('created_at', '<', CarbonImmutable::today()->subYears(2))->delete();

        return $deleted;
    }

    /** How long raw visitor events are kept, in days (30 to 730). */
    public static function rawDays(): int
    {
        return max(30, min(730, (int) setting('analytics_raw_days', 180)));
    }

    /** How long daily totals and lettings steps are kept, in months (12 to 120). */
    public static function summaryMonths(): int
    {
        return max(12, min(120, (int) setting('analytics_summary_months', 36)));
    }

    /** @return array<string, mixed> */
    private function row(object $r, string $dimension, string $key, bool $geo = false): array
    {
        return [
            'date' => (string) $r->d,
            'dimension' => $dimension,
            'key' => mb_substr($key, 0, 191),
            'views' => (int) $r->views,
            'visitors' => (int) $r->visitors,
            'sessions' => (int) $r->sessions,
            'engaged_seconds' => (int) $r->engaged_seconds,
            'engagements' => (int) $r->engagements,
            'lat' => $geo && $r->lat !== null ? round((float) $r->lat, 1) : null,
            'lng' => $geo && $r->lng !== null ? round((float) $r->lng, 1) : null,
            'is_sample' => (bool) $r->is_sample,
        ];
    }
}
