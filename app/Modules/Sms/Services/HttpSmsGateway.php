<?php

declare(strict_types=1);

namespace App\Modules\Sms\Services;

use App\Modules\Sms\Contracts\SmsGateway;
use Illuminate\Support\Facades\Http;

final class HttpSmsGateway implements SmsGateway
{
    public function send(string $recipient, string $message, bool $masking = true): void
    {
        Http::withToken((string) config('docora.sms.key'))
            ->timeout(10)
            ->post((string) config('docora.sms.url'), array_filter([
                'to' => $recipient,
                'message' => $message,
                'sender' => $masking ? config('docora.sms.sender') : config('docora.sms.non_masking_sender'),
            ], fn ($value): bool => $value !== null && $value !== ''))
            ->throw();
    }
}
