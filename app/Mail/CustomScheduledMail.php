<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** An automatic email whose subject and text staff rewrote by hand under Settings → Upcoming Emails. */
class CustomScheduledMail extends Mailable
{
    public function __construct(public string $mailSubject, public string $body) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->mailSubject);
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.custom-scheduled');
    }
}
