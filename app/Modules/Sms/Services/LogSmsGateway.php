<?php

declare(strict_types=1);

namespace App\Modules\Sms\Services;

use App\Modules\Sms\Contracts\SmsGateway;
use Illuminate\Support\Facades\Log;

final class LogSmsGateway implements SmsGateway
{
    public function send(string $recipient, string $message, bool $masking = true): void
    {
        Log::info('sms', ['to' => $recipient, 'message' => $message, 'masking' => $masking]);
    }
}
