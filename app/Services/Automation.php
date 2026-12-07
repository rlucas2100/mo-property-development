<?php

namespace App\Services;

use App\Mail\DailyDigest;
use App\Models\Activity;
use App\Models\Property;
use App\Models\Tenancy;
use App\Services\Analytics\Aggregator;
use App\Services\Sms\Texts;
use App\Support\Notify;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * The jobs that keep everything up to date by themselves: rent charges, the to-do
 * list, Airbnb and Booking.com calendars, the visitor statistics, the 7am email,
 * and deleting enquiries after 12 months (the promise on the privacy page).
 *
 * The live server has no command line, so this runs three ways: from the secret
 * cron address (/mohit/cron/<token>, which an online cron service can visit every
 * 15 minutes), quietly after admin pages have been sent, and from Laravel's
 * scheduler where there is one (Docker, a VPS).
 */
class Automation
{
    /** How often each job may run, in minutes. */
    private const EVERY = ['rent' => 360, 'reminders' => 60, 'calendars' => 180, 'analytics' => 60, 'retention' => 1440, 'texts' => 5];

    public function __construct(
        private RentLedger $ledger,
        private Reminders $reminders,
        private IcalImporter $calendars,
        private Aggregator $analytics,
        private EnquiryRetention $retention,
        private Texts $texts,
    ) {}

    /** Run whatever is due. @return array<string, mixed> what ran */
    public function runDue(bool $force = false): array
    {
        $lock = Cache::lock('automation:running', 300);
        if (! $lock->get()) {
            return ['skipped' => 'Already running'];
        }

        $ran = [];
        try {
            if ($force || $this->due('rent')) {
                $ran['rent'] = $this->attempt('rent', fn () => $this->rentCharges());
            }
            if ($force || $this->due('reminders')) {
                $ran['reminders'] = $this->attempt('reminders', fn () => $this->reminders->sync());
            }
            if ($force || $this->due('calendars')) {
                $ran['calendars'] = $this->attempt('calendars', fn () => $this->syncCalendars());
            }
            if ($force || $this->due('analytics')) {
                $ran['analytics'] = $this->attempt('analytics', fn () => $this->analytics->run());
            }
            if ($force || $this->due('retention')) {
                $ran['retention'] = $this->attempt('retention', fn () => $this->retention->run());
            }
            if ($this->digestDue()) {
                $ran['digest'] = $this->attempt('digest', fn () => $this->sendDigest());
            }
            if ($force || $this->due('texts')) {
                $ran['texts'] = $this->attempt('texts', fn () => $this->texts->sendWaiting());
            }
        } finally {
            $lock->release();
            Cache::forever('automation:last_run', now()->toIso8601String());
        }

        return $ran;
    }

    /** Work through queued jobs (such as Claude summaries) for up to this many seconds. */
    public function workQueue(int $seconds = 20): void
    {
        if (config('queue.default') !== 'database' || ! DB::table('jobs')->exists()) {
            return;
        }

        Artisan::call('queue:work', [
            '--stop-when-empty' => true,
            '--max-time' => $seconds,
            '--tries' => 2,
            '--quiet' => true,
        ]);
    }

    /** After an admin page has gone to the browser: catch up, at most every ten minutes. */
    public function runAfterRequest(): void
    {
        try {
            if (Cache::add('automation:after-request', true, 600)) {
                $this->runDue();
            }
            if (Cache::add('automation:after-request:queue', true, 60)) {
                $this->workQueue(15);
            }
        } catch (Throwable $e) {
            Log::warning('Automation after request failed', ['error' => $e->getMessage()]);
        }
    }

    /** When each job last ran, for the Settings page. @return array<string, ?string> */
    public function lastRuns(): array
    {
        return collect([...array_keys(self::EVERY), 'digest', 'last_run'])
            ->mapWithKeys(fn ($job) => [$job => Cache::get($job === 'last_run' ? 'automation:last_run' : "automation:{$job}")])
            ->all();
    }

    private function due(string $job): bool
    {
        $last = Cache::get("automation:{$job}");
        if ($last && CarbonImmutable::parse($last)->addMinutes(self::EVERY[$job])->isFuture()) {
            return false;
        }
        Cache::forever("automation:{$job}", now()->toIso8601String());

        return true;
    }

    private function attempt(string $job, callable $work): mixed
    {
        try {
            return $work();
        } catch (Throwable $e) {
            Log::error("Automation job '{$job}' failed", ['error' => $e->getMessage()]);

            return ['error' => $e->getMessage()];
        }
    }

    /** @return array{charges: int} */
    private function rentCharges(): array
    {
        $added = 0;
        Tenancy::query()->current()->get()->each(function (Tenancy $tenancy) use (&$added) {
            $added += $this->ledger->generate($tenancy);
        });

        return ['charges' => $added];
    }

    /** @return array<string, array<string, mixed>> */
    private function syncCalendars(): array
    {
        $results = [];
        Property::query()->whereNotNull('ical_url')->where('ical_url', '!=', '')->where('status', '!=', 'archived')->get()
            ->each(function (Property $property) use (&$results) {
                $stats = $this->calendars->sync($property);
                $results[$property->slug] = $stats;
                if ($stats['error']) {
                    Activity::log('calendar_failed', "Calendar for {$property->name}: {$stats['error']}", $property);
                }
            });

        return $results;
    }

    private function digestDue(): bool
    {
        if (now()->hour < 7 || Cache::get('automation:digest') === now()->toDateString()) {
            return false;
        }

        return (setting('digest_enabled') && Notify::recipients() !== []) || $this->texts->anyoneWants('digest');
    }

    /** @return array{sent: int, items: int, texts: int} */
    private function sendDigest(): array
    {
        Cache::forever('automation:digest', now()->toDateString());
        $digest = DailyDigest::gather();

        if ($digest['count'] === 0) {
            return ['sent' => 0, 'items' => 0, 'texts' => 0];   // nothing to say: no email or text
        }

        $sent = 0;
        if (setting('digest_enabled')) {
            foreach (Notify::recipients() as $email) {
                Mail::to($email)->send(new DailyDigest($digest));
                $sent++;
            }
        }

        // The text waits for the end of each person's quiet hours.
        $texts = $this->texts->alert('digest', DailyDigest::textLine($digest), route('admin.dashboard'));

        return ['sent' => $sent, 'items' => $digest['count'], 'texts' => $texts];
    }
}
