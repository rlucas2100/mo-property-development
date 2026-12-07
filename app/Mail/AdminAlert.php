<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** A short email to the owners: a new enquiry, a repair reported, a payment made. */
class AdminAlert extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /** @param list<string> $lines */
    public function __construct(
        public string $heading,
        public array $lines,
        public string $url,
        public string $button = 'Open it',
        public bool $urgent = false,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: ($this->urgent ? 'Urgent: ' : '').$this->heading);
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.alert',
            text: 'mail.alert-text',
            with: ['brand' => setting('brand_name')],
        );
    }
}
