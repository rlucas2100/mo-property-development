<?php

namespace App\Services\Sms;

use App\Jobs\SendText;
use App\Models\SmsMessage;
use App\Models\User;
use App\Support\AlertSettings;
use App\Support\Notify;
use App\Support\Phone;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Text message alerts to staff: who gets which alert, quiet hours, several
 * alerts combined into one text, a monthly limit, retries, and the codes that
 * confirm a mobile number. A text that can't be sent never stops what caused it
 * (an enquiry, a repair report): the email alert still goes, and the text is
 * tried again on the next automatic run.
 */
class Texts
{
    /** More ordinary alerts than this in an hour wait, and go out together. */
    public const PER_HOUR = 4;

    public const CODE_MINUTES = 10;

    public static function gateway(): Gateway
    {
        return match (config('services.sms.provider')) {
            'twilio' => new TwilioGateway,
            'log' => new LogGateway,
            default => new NullGateway,
        };
    }

    /** The provider has its keys and texts are switched on in Settings. */
    public static function enabled(): bool
    {
        return (bool) setting('sms_enabled') && self::gateway()->ready();
    }

    /**
     * An alert for everyone who asked for this kind by text.
     *
     * @return int how many people it was for
     */
    public function alert(string $kind, string $message, ?string $url = null, bool $urgent = false): int
    {
        if (! self::enabled() || ! array_key_exists($kind, AlertSettings::KINDS)) {
            return 0;
        }

        $count = 0;
        foreach (User::query()->whereNotNull('phone')->get() as $user) {
            $number = AlertSettings::textNumber($user, $kind);
            if ($number === null) {
                continue;
            }

            $sms = SmsMessage::query()->create([
                'user_id' => $user->id,
                'kind' => $kind,
                'to' => $number,
                'body' => SmsText::make($message, $url, self::brand()),
                'urgent' => $urgent,
                'status' => 'waiting',
            ]);
            $this->sendOrWait($sms, $user);
            $count++;
        }

        return $count;
    }

    /** Whether anyone wants this kind of alert by text (to skip work nobody needs). */
    public function anyoneWants(string $kind): bool
    {
        if (! self::enabled()) {
            return false;
        }

        return User::query()->whereNotNull('phone')->get()->contains(fn (User $user) => AlertSettings::textNumber($user, $kind) !== null);
    }

    /**
     * Send texts whose quiet hours are over (combining several into one), and
     * try failed ones again. Runs with the other automatic jobs.
     *
     * @return array{sent: int, retried: int}
     */
    public function sendWaiting(): array
    {
        $now = now()->toImmutable();
        $sent = 0;
        $retried = 0;

        // Texts that failed in the last two hours get two more tries.
        SmsMessage::query()->where('status', 'failed')->where('attempts', '<', 3)
            ->whereIn('kind', array_keys(AlertSettings::KINDS + ['summary' => true]))
            ->where('created_at', '>=', $now->subHours(2))->get()
            ->each(function (SmsMessage $sms) use (&$retried) {
                $retried += $this->deliver($sms) ? 1 : 0;
            });

        $waiting = SmsMessage::query()->where('status', 'waiting')
            ->where(fn ($q) => $q->whereNull('send_after')->orWhere('send_after', '<=', $now))
            ->orderBy('id')->get()->groupBy('user_id');

        foreach ($waiting as $userId => $texts) {
            $user = User::query()->find($userId);
            $number = $user ? AlertSettings::confirmedNumber($user) : null;
            $settings = $user ? AlertSettings::for($user) : null;

            if (! $user || ! $number || ! $settings['texts']) {
                SmsMessage::query()->whereKey($texts->pluck('id')->all())->update(['status' => 'skipped', 'error' => 'Text alerts were turned off']);

                continue;
            }
            if (AlertSettings::inQuietHours($settings, $now)) {
                SmsMessage::query()->whereKey($texts->pluck('id')->all())->update(['send_after' => AlertSettings::quietEnds($settings, $now)]);

                continue;
            }
            if ($this->overLimit()) {
                $this->skipForLimit($texts);

                continue;
            }

            // The morning summary goes on its own; anything else is combined.
            [$summaries, $alerts] = $texts->partition(fn (SmsMessage $sms) => $sms->kind === 'digest');
            foreach ($summaries as $sms) {
                $sent += $this->deliver($sms) ? 1 : 0;
            }
            if ($alerts->count() === 1) {
                $sent += $this->deliver($alerts->first()) ? 1 : 0;
            } elseif ($alerts->count() > 1) {
                $combined = SmsMessage::query()->create([
                    'user_id' => $user->id,
                    'kind' => 'summary',
                    'to' => $number,
                    'body' => SmsText::make($this->combine($alerts), route('admin.dashboard'), self::brand()),
                    'urgent' => $alerts->contains('urgent', true),
                    'status' => 'sending',
                ]);
                SmsMessage::query()->whereKey($alerts->pluck('id')->all())->update(['status' => 'combined', 'combined_into' => $combined->id]);
                $sent += $this->deliver($combined) ? 1 : 0;
            }
        }

        // Keep six months of texts, for the record on the Settings page.
        if (Cache::add('sms:pruned:'.$now->toDateString(), true, 86400)) {
            SmsMessage::query()->where('created_at', '<', $now->subMonths(6))->delete();
        }

        return ['sent' => $sent, 'retried' => $retried];
    }

    /** Send one text now. True if the provider accepted it. Never throws. */
    public function deliver(SmsMessage $sms): bool
    {
        $gateway = self::gateway();

        try {
            $result = $gateway->send($sms->to, $sms->body);
        } catch (Throwable $e) {
            $result = ['id' => null, 'segments' => null, 'error' => mb_substr($e->getMessage(), 0, 250)];
        }

        try {
            $sms->forceFill([
                'status' => $result['error'] === null ? 'sent' : 'failed',
                'provider' => $gateway->name(),
                'provider_id' => $result['id'],
                'segments' => $result['segments'] ?? SmsText::segments($sms->body),
                'attempts' => $sms->attempts + 1,
                'error' => $result['error'],
                'sent_at' => $result['error'] === null ? now() : null,
            ])->save();
        } catch (Throwable $e) {
            Log::warning('Could not record a text message', ['error' => $e->getMessage()]);
        }

        if ($result['error'] !== null) {
            Log::warning('A text message alert was not sent', ['kind' => $sms->kind, 'error' => $result['error']]);
        }

        return $result['error'] === null;
    }

    /**
     * Text a code to confirm a mobile number. Returns true, or the reason it failed.
     */
    public function sendCode(User $user, string $number): true|string
    {
        if (! self::gateway()->ready()) {
            return 'Text messages are not set up on the server yet.';
        }

        $code = (string) random_int(100000, 999999);
        Cache::put($this->codeKey($user), ['number' => $number, 'hash' => $this->hash($code), 'tries' => 0], now()->addMinutes(self::CODE_MINUTES));

        $sms = SmsMessage::query()->create([
            'user_id' => $user->id,
            'kind' => 'code',
            'to' => $number,
            'body' => SmsText::make("Your code is {$code}. It works for ".self::CODE_MINUTES." minutes. If you didn't ask for it, you can ignore this text.", null, self::brand()),
            'status' => 'sending',
        ]);

        return $this->deliver($sms) ? true : (string) $sms->error;
    }

    /** The number waiting to be confirmed, if a code was sent recently. */
    public function pendingNumber(User $user): ?string
    {
        return Cache::get($this->codeKey($user))['number'] ?? null;
    }

    /**
     * Check a code. Returns the confirmed number, or the reason it didn't work.
     *
     * @return array{ok: bool, number?: string, error?: string}
     */
    public function confirmCode(User $user, string $code): array
    {
        $pending = Cache::get($this->codeKey($user));
        if (! is_array($pending)) {
            return ['ok' => false, 'error' => 'The code has run out. Please send a new one.'];
        }
        if ($pending['tries'] >= 5) {
            Cache::forget($this->codeKey($user));

            return ['ok' => false, 'error' => 'Too many tries. Please send a new code.'];
        }
        if (! hash_equals($pending['hash'], $this->hash(trim($code)))) {
            $pending['tries']++;
            Cache::put($this->codeKey($user), $pending, now()->addMinutes(self::CODE_MINUTES));

            return ['ok' => false, 'error' => 'That code is not right. Please check the text and try again.'];
        }

        Cache::forget($this->codeKey($user));

        return ['ok' => true, 'number' => $pending['number']];
    }

    /** A test text to the person's confirmed number. Returns true, or the reason it failed. */
    public function test(User $user): true|string
    {
        $number = AlertSettings::confirmedNumber($user);
        if (! $number) {
            return 'Please confirm your mobile number first.';
        }
        if (! self::gateway()->ready()) {
            return 'Text messages are not set up on the server yet.';
        }

        $sms = SmsMessage::query()->create([
            'user_id' => $user->id,
            'kind' => 'test',
            'to' => $number,
            'body' => SmsText::make('This is a test. Text alerts are working.', null, self::brand()),
            'status' => 'sending',
        ]);

        return $this->deliver($sms) ? true : (string) $sms->error;
    }

    /** @return array<string, mixed> for the Settings page */
    public static function status(): array
    {
        $gateway = self::gateway();
        $month = fn () => SmsMessage::query()->where('status', 'sent')->where('sent_at', '>=', now()->startOfMonth());
        $segments = (int) $month()->sum('segments');
        $price = (int) config('services.sms.price_pence', 5);

        return [
            'provider' => $gateway->name(),
            'ready' => $gateway->ready(),
            'enabled' => (bool) setting('sms_enabled'),
            'from' => config('services.sms.from') ?: (config('services.twilio.messaging_service') ? 'Twilio messaging service' : null),
            'cap' => (int) setting('sms_monthly_cap'),
            'month' => ['texts' => $month()->count(), 'segments' => $segments, 'cost' => $segments * $price, 'price' => $price],
            'people' => User::query()->whereNotNull('phone')->orderBy('name')->get()
                ->filter(fn (User $user) => AlertSettings::for($user)['texts'] && AlertSettings::confirmedNumber($user))
                ->map(fn (User $user) => [
                    'name' => $user->name,
                    'number' => Phone::ending(AlertSettings::confirmedNumber($user)),
                    'kinds' => collect(AlertSettings::for($user)['kinds'])->filter()->keys()
                        ->filter(fn ($kind) => AlertSettings::allowed($user, $kind))
                        ->map(fn ($kind) => AlertSettings::KINDS[$kind]['label'])->values(),
                ])->values(),
            'recent' => self::recent(),
        ];
    }

    /** @return list<array<string, mixed>> */
    public static function recent(?User $user = null, int $limit = 10): array
    {
        return SmsMessage::query()->with('user:id,name')
            ->when($user, fn ($q) => $q->where('user_id', $user->id))
            ->whereIn('status', ['sent', 'failed', 'waiting', 'skipped'])
            ->latest('id')->limit($limit)->get()
            ->map(fn (SmsMessage $sms) => [
                'id' => $sms->id,
                'to' => $sms->user?->name ?? Phone::ending($sms->to),
                'kind' => AlertSettings::KINDS[$sms->kind]['label'] ?? match ($sms->kind) {
                    'summary' => 'Several alerts together',
                    'code' => 'Code to confirm a number',
                    'test' => 'Test text',
                    default => ucfirst(str_replace('_', ' ', $sms->kind)),
                },
                'body' => $sms->body,
                'status' => $sms->status,
                'error' => $sms->error,
                'at' => ($sms->sent_at ?? $sms->created_at)?->toIso8601String(),
                'sendAfter' => $sms->status === 'waiting' ? $sms->send_after?->toIso8601String() : null,
            ])->all();
    }

    private function sendOrWait(SmsMessage $sms, User $user): void
    {
        $settings = AlertSettings::for($user);
        $now = now()->toImmutable();

        if ($this->overLimit()) {
            $this->skipForLimit(collect([$sms]));

            return;
        }
        if (AlertSettings::inQuietHours($settings, $now) && ! ($sms->urgent && $settings['urgent_at_night'])) {
            $sms->update(['send_after' => AlertSettings::quietEnds($settings, $now)]);

            return;
        }
        if (! $sms->urgent && $this->sentInLastHour($user) >= self::PER_HOUR) {
            $sms->update(['send_after' => $now->addMinutes(20)]);   // combined with any others then

            return;
        }

        $sms->update(['status' => 'sending']);
        $job = new SendText($sms->id);

        // On a web page, send once the page has gone to the browser, so nobody waits for it.
        app()->runningInConsole() ? dispatch_sync($job) : dispatch($job)->afterResponse();
    }

    /** "2 new enquiries and 1 urgent repair." */
    private function combine(Collection $alerts): string
    {
        $parts = $alerts->countBy('kind')->map(function (int $count, string $kind) {
            [$one, $many] = AlertSettings::COUNTED[$kind] ?? ['alert', 'alerts'];

            return $count.' '.($count === 1 ? $one : $many);
        })->values();

        $list = $parts->count() > 1 ? $parts->slice(0, -1)->implode(', ').' and '.$parts->last() : $parts->first();

        return 'While you were away: '.$list.'.';
    }

    private function overLimit(): bool
    {
        $cap = (int) setting('sms_monthly_cap');

        return $cap > 0 && SmsMessage::query()->whereIn('status', ['sent', 'sending'])
            ->whereIn('kind', array_keys(AlertSettings::KINDS + ['summary' => true]))
            ->where('created_at', '>=', now()->startOfMonth())->count() >= $cap;
    }

    private function skipForLimit(Collection $texts): void
    {
        SmsMessage::query()->whereKey($texts->pluck('id')->all())->update(['status' => 'skipped', 'error' => 'Monthly limit for texts reached']);

        // Say so once a month, by email only.
        if (Cache::add('sms:limit:'.now()->format('Y-m'), true, now()->addMonth())) {
            Notify::admins(
                'Text alerts are paused until next month',
                ['The site has sent '.setting('sms_monthly_cap').' texts this month, the limit set in Settings.', 'Email alerts carry on as normal. You can raise the limit in Settings.'],
                route('admin.settings.edit'),
                'Open settings',
            );
        }
    }

    private function sentInLastHour(User $user): int
    {
        return SmsMessage::query()->where('user_id', $user->id)->whereIn('status', ['sent', 'sending'])
            ->whereIn('kind', array_keys(AlertSettings::KINDS + ['summary' => true]))
            ->where('created_at', '>=', now()->subHour())->count();
    }

    private static function brand(): string
    {
        return (string) setting('brand_name');
    }

    private function codeKey(User $user): string
    {
        return 'sms:code:'.$user->id;
    }

    private function hash(string $code): string
    {
        return hash_hmac('sha256', $code, (string) config('app.key'));
    }
}
