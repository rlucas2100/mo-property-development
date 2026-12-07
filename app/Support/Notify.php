<?php

namespace App\Support;

use App\Mail\AdminAlert;
use App\Models\User;
use App\Services\Sms\Texts;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Alerts to the people who run the business: an email to the addresses in
 * Admin > Settings > "Send alerts to", and a text to anyone who asked for that
 * kind of alert by text (Account > Alerts).
 */
final class Notify
{
    /** @return list<string> */
    public static function recipients(): array
    {
        $configured = array_filter(array_map('trim', explode(',', (string) setting('notify_email'))));
        $emails = $configured !== [] ? $configured : User::query()->whereNotNull('email')->pluck('email')->all();

        return array_values(array_unique(array_filter($emails, fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL))));
    }

    /**
     * A short alert: a subject, a few plain lines and one button. Queued, so the
     * visitor never waits for the email to send.
     *
     * @param  list<string>  $lines
     * @param  string|null  $kind  which text alert this is (see AlertSettings::KINDS); null = email only
     * @param  string|null  $text  the short version for a text, without names or contact details
     */
    public static function admins(string $subject, array $lines, string $url, string $button = 'Open it', bool $urgent = false, ?string $kind = null, ?string $text = null): void
    {
        try {
            foreach (self::recipients() as $email) {
                Mail::to($email)->queue(new AdminAlert($subject, $lines, $url, $button, $urgent));
            }
        } catch (Throwable $e) {
            Log::warning('Could not queue an alert email', ['subject' => $subject, 'error' => $e->getMessage()]);
        }

        if ($kind !== null) {
            try {
                app(Texts::class)->alert($kind, $text ?? $subject, $url, $urgent);
            } catch (Throwable $e) {
                Log::warning('Could not send a text alert', ['kind' => $kind, 'error' => $e->getMessage()]);
            }
        }
    }
}
