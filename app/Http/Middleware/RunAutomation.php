<?php

namespace App\Http\Middleware;

use App\Services\Automation;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * After an admin page has been sent to the browser, catch up on the background
 * jobs (rent charges, reminders, calendars, queued summaries). The live server has
 * no command line, so this keeps things moving even without the cron address.
 */
class RunAutomation
{
    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        if ($request->user() && ! app()->runningUnitTests() && $request->isMethod('GET')) {
            app(Automation::class)->runAfterRequest();
        }
    }
}
