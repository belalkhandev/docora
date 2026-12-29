<?php

namespace App\Modules\Prescriptions\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

final class FollowUpReminderMail extends Mailable implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly array $data, string $language)
    {
        $this->locale($language);
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('mail.follow_up.subject', ['doctor' => $this->data['doctor']]));
    }

    public function content(): Content
    {
        return new Content(view: 'mail.follow-up', with: ['data' => $this->data]);
    }
}
