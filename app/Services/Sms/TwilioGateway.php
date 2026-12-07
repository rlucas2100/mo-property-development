<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Twilio's Messages API, called directly (no extra package to install on the
 * hosting). An API key and secret are used if set, because they can be
 * cancelled on their own; otherwise the account's auth token.
 */
final class TwilioGateway implements Gateway
{
    public function name(): string
    {
        return 'twilio';
    }

    public function ready(): bool
    {
        $twilio = (array) config('services.twilio');
        $auth = (filled($twilio['key'] ?? null) && filled($twilio['secret'] ?? null)) || filled($twilio['token'] ?? null);
        $from = filled(config('services.sms.from')) || filled($twilio['messaging_service'] ?? null);

        return preg_match('/^AC[0-9a-fA-F]{32}$/', (string) ($twilio['sid'] ?? '')) === 1 && $auth && $from;
    }

    public function send(string $to, string $body): array
    {
        if (! $this->ready()) {
            return ['id' => null, 'segments' => null, 'error' => 'Twilio is not set up in the server settings.'];
        }

        $twilio = (array) config('services.twilio');
        [$user, $password] = filled($twilio['key'] ?? null)
            ? [$twilio['key'], $twilio['secret']]
            : [$twilio['sid'], $twilio['token']];

        $params = ['To' => $to, 'Body' => $body];
        if (filled($twilio['messaging_service'] ?? null)) {
            $params['MessagingServiceSid'] = $twilio['messaging_service'];
        } else {
            $params['From'] = config('services.sms.from');
        }

        try {
            $response = Http::asForm()
                ->withBasicAuth((string) $user, (string) $password)
                ->connectTimeout(5)
                ->timeout(15)
                ->post('https://api.twilio.com/2010-04-01/Accounts/'.$twilio['sid'].'/Messages.json', $params);
        } catch (Throwable $e) {
            return ['id' => null, 'segments' => null, 'error' => mb_substr('Could not reach Twilio: '.$e->getMessage(), 0, 250)];
        }

        if ($response->successful() && is_string($response->json('sid'))) {
            return ['id' => $response->json('sid'), 'segments' => ((int) $response->json('num_segments')) ?: null, 'error' => null];
        }

        $reason = $response->json('message') ?: 'Twilio said '.$response->status();
        if ($response->json('code')) {
            $reason .= ' (Twilio code '.$response->json('code').')';
        }

        return ['id' => null, 'segments' => null, 'error' => mb_substr((string) $reason, 0, 250)];
    }
}
