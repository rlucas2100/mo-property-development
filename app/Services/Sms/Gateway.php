<?php

namespace App\Services\Sms;

/** A text message service. Chosen with SMS_PROVIDER in the server settings. */
interface Gateway
{
    /** twilio, log or none */
    public function name(): string;

    /** Whether the keys it needs are in the server settings. */
    public function ready(): bool;

    /**
     * Send one text. Never throws: a problem comes back as the error.
     *
     * @return array{id: ?string, segments: ?int, error: ?string}
     */
    public function send(string $to, string $body): array;
}
