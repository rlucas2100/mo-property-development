<?php

namespace App\Jobs;

use App\Models\AnalyticsEvent;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

/** Saves one anonymous visitor event, away from the visitor's page load. */
class RecordAnalyticsEvent implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    /** @param array<string, mixed> $event already anonymous: no IP address, no browser string */
    public function __construct(public array $event) {}

    public function handle(): void
    {
        try {
            AnalyticsEvent::query()->insert($this->event);
        } catch (Throwable $e) {
            // Statistics are never worth an error: note it and move on.
            Log::warning('Could not save a visitor statistic', ['error' => $e->getMessage()]);
        }
    }
}
