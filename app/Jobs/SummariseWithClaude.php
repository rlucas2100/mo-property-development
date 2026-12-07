<?php

namespace App\Jobs;

use App\Models\Issue;
use App\Models\Message;
use App\Services\ClaudeSummaries;
use App\Services\MessageSummariser;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * After the built-in short version is saved, ask Claude for a clearer one and
 * merge it in (the built-in safety checks are kept). Runs from the queue, which
 * the web cron and the after-request runner work through on shared hosting.
 */
class SummariseWithClaude implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $backoff = 60;

    public int $timeout = 90;

    public function __construct(public Message|Issue $record) {}

    public function handle(ClaudeSummaries $claude, MessageSummariser $summariser): void
    {
        $record = $this->record->fresh();
        if ($record === null || ! ClaudeSummaries::enabled()) {
            return;
        }

        $isMessage = $record instanceof Message;
        $text = $isMessage ? $record->body : trim($record->title."\n".$record->description);
        $tenant = $isMessage
            ? ($record->tenant?->first_name ?? $record->from_name)
            : ($record->reporter_name ?? $record->tenancy?->tenant?->first_name);
        $when = $isMessage ? $record->received_at : $record->reported_at;

        $ai = $claude->summarise($text, $when);
        if ($ai === null) {
            return;   // the built-in version stays
        }

        $merged = $summariser->merge($summariser->summarise($text, ['tenant' => $tenant, 'received_at' => $when]), $ai, $tenant);

        if ($isMessage) {
            $record->summary = $merged['summary'];
            $record->signals = $merged['signals'];
            $record->topic = $merged['topic'];
            $record->urgency = $merged['urgency'];
        } else {
            $record->summary = $merged['summary'] + ['signals' => $merged['signals']];
            $record->hazard = $record->hazard || $merged['hazard'];
        }

        $record->saveQuietly();
    }
}
