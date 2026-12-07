<?php

use App\Services\Automation;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

/*
| The automatic jobs: rent charges, reminders, Airbnb calendars, the morning
| email, and deleting enquiries after 12 months. On a server with a command
| line, the scheduler runs them; on shared hosting, the cron link
| (/cron/{token}) or the admin pages do the same.
*/

Artisan::command('tyrian:run {--force : Run every job now, even if it ran recently}', function (Automation $automation) {
    $ran = $automation->runDue((bool) $this->option('force'));

    if (isset($ran['skipped'])) {
        $this->warn($ran['skipped']);

        return;
    }

    $this->info($ran === [] ? 'Nothing was due.' : 'Ran: '.implode(', ', array_keys($ran)));
    $automation->workQueue(30);
})->purpose('Make rent charges, sync reminders and calendars, and send the morning email');

Schedule::command('tyrian:run')->everyFifteenMinutes()->withoutOverlapping();

// Where there is a scheduler: refresh the free town database each month (DB-IP updates it monthly).
Schedule::command('analytics:geoip')->monthlyOn(3, '04:20');
