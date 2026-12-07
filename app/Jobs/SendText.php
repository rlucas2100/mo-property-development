<?php

namespace App\Jobs;

use App\Models\SmsMessage;
use App\Services\Sms\Texts;
use Illuminate\Foundation\Bus\Dispatchable;

/**
 * Sends one text alert. Run straight after the page has gone to the browser
 * (shared hosting has no queue worker), or straight away from the command line.
 */
class SendText
{
    use Dispatchable;

    public function __construct(public int $id) {}

    public function handle(Texts $texts): void
    {
        $sms = SmsMessage::query()->find($this->id);

        if ($sms && in_array($sms->status, ['waiting', 'sending'], true)) {
            $texts->deliver($sms);
        }
    }
}
