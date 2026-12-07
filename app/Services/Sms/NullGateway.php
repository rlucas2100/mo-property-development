<?php

namespace App\Services\Sms;

/** No text message service chosen yet (SMS_PROVIDER is empty). */
final class NullGateway implements Gateway
{
    public function name(): string
    {
        return 'none';
    }

    public function ready(): bool
    {
        return false;
    }

    public function send(string $to, string $body): array
    {
        return ['id' => null, 'segments' => null, 'error' => 'Text messages are not set up on the server yet.'];
    }
}
