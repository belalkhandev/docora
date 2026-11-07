<?php

declare(strict_types=1);

namespace App\Modules\Auth\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

final class VerificationCodeMail extends Mailable
{
    public function __construct(public readonly string $name, public readonly string $code, public readonly int $minutes) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: config('app.name').' verification code');
    }

    public function content(): Content
    {
        $app = e(config('app.name'));
        $name = e($this->name);
        $code = e($this->code);

        return new Content(htmlString: <<<HTML
            <p>Hello {$name},</p>
            <p>Your {$app} verification code is:</p>
            <p style="font-size:28px;font-weight:700;letter-spacing:6px">{$code}</p>
            <p>It expires in {$this->minutes} minutes. If you did not create an account, you can ignore this email.</p>
            HTML);
    }
}
