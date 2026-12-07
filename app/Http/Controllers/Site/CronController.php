<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Services\Automation;
use Illuminate\Http\JsonResponse;

/**
 * For a free online cron service (for example cron-job.org) to open every
 * 15 minutes: adds rent charges, refreshes reminders, syncs calendars, sends
 * the morning email and works through queued emails and summaries.
 */
class CronController extends Controller
{
    public function __invoke(string $token, Automation $automation): JsonResponse
    {
        $expected = (string) config('site.cron_token');
        abort_unless($expected !== '' && hash_equals($expected, $token), 404);

        $results = $automation->runDue();
        $automation->workQueue(25);

        return response()->json(['ok' => true, 'ran' => $results, 'at' => now()->toIso8601String()])
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
