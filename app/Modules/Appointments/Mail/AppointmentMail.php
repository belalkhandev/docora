<?php

declare(strict_types=1);

namespace App\Modules\Appointments\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

final class AppointmentMail extends Mailable implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly string $kind, public readonly array $data, string $language)
    {
        $this->locale($language);
        $this->afterCommit();
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __("mail.{$this->kind}.subject", ['doctor' => $this->data['doctor'], 'date' => $this->data['short_date']]));
    }

    public function content(): Content
    {
        return new Content(view: "mail.{$this->kind}", with: ['data' => $this->data]);
    }
}
