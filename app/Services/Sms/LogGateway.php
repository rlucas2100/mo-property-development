<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/** For trying things out: writes each text to the log (storage/logs) instead of sending it. */
final class LogGateway implements Gateway
{
    public function name(): string
    {
        return 'log';
    }

    public function ready(): bool
    {
        return true;
    }

    public function send(string $to, string $body): array
    {
        Log::info('Text message (not sent: SMS_PROVIDER is "log")', ['to' => $to, 'body' => $body]);

        return ['id' => 'log-'.Str::lower(Str::random(12)), 'segments' => SmsText::segments($body), 'error' => null];
    }
}
