<?php

declare(strict_types=1);

namespace App\Modules\Sms\Contracts;

interface SmsGateway
{
    public function send(string $recipient, string $message, bool $masking = true): void;
}
