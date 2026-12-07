<?php

namespace App\Services\Analytics;

use App\Models\AnalyticsEvent;
use App\Models\Property;
use App\Models\Tenant;
use App\Services\Analytics\Reports\FinanceReport;
use App\Services\Analytics\Reports\MaintenanceReport;
use App\Services\Analytics\Reports\MarketingReport;
use App\Services\Analytics\Reports\VisitorReport;
use App\Services\RentLedger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Puts the four parts of the analytics dashboard together, with the plain
 * English summary, and keeps the result for ten minutes. Any change to the
 * figures (a payment, a repair, the hourly add-up) clears the stored copy.
 */
class Dashboard
{
    private static bool $stale = false;

    public function __construct(private Request $request, private RentLedger $ledger) {}

    /**
     * @param  array{money: bool}  $can  what the person looking may see
     * @return array<string, mixed>
     */
    public function build(Period $period, ?int $propertyId, bool $withSample, array $can): array
    {
        $key = 'analytics:dashboard:'.self::version().':'.md5(json_encode([$period->key(), $propertyId, $withSample, $can, $this->request->getBasePath()]));

        return Cache::remember($key, 600, fn () => $this->compute($period, $propertyId, $withSample, $can));
    }

    /** @return array<string, mixed> */
    public function compute(Period $period, ?int $propertyId, bool $withSample, array $can): array
    {
        $pages = new SitePages($this->request);
        $sections = [
            'visitors' => (new VisitorReport($period, $propertyId, $withSample, $pages, $this->request->getHost()))->build(),
            'marketing' => (new MarketingReport($period, $propertyId, $withSample))->build(),
            'finance' => $can['money'] ? (new FinanceReport($period, $propertyId, $withSample, $this->ledger))->build() : null,
            'maintenance' => (new MaintenanceReport($period, $propertyId, $withSample, $can['money']))->build(),
        ];

        return $sections + [
            'insights' => Insights::from(array_filter($sections), $period),
            'generatedAt' => now()->toIso8601String(),
        ];
    }

    /** Whether the made-up sample figures are still in the database. */
    public static function hasSample(): bool
    {
        try {
            return Tenant::query()->where('is_sample', true)->exists()
                || AnalyticsEvent::query()->where('is_sample', true)->exists()
                || Property::query()->where('is_sample', true)->exists();
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Forget the stored dashboards. Many changes can come at once (adding the
     * sample data saves hundreds of rows), so normally this only marks them
     * as out of date, and flushPending() clears them once when the request,
     * command or queued job finishes. Pass $now to clear them straight away.
     */
    public static function flush(bool $now = false): void
    {
        if ($now || app()->runningUnitTests()) {
            self::$stale = false;
            self::bump();

            return;
        }

        self::$stale = true;
    }

    /** Clear the stored dashboards if anything changed (see AppServiceProvider). */
    public static function flushPending(): void
    {
        if (self::$stale) {
            self::$stale = false;
            self::bump();
        }
    }

    private static function bump(): void
    {
        try {
            Cache::forever('analytics:version', self::version() + 1);
        } catch (Throwable) {
            // The cache being unavailable only means a slightly older dashboard.
        }
    }

    public static function version(): int
    {
        try {
            return (int) Cache::get('analytics:version', 1);
        } catch (Throwable) {
            return 1;
        }
    }
}
