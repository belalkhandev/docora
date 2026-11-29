<?php

declare(strict_types=1);

namespace App\Modules\Sms\Services;

use App\Modules\Sms\Enums\SmsKind;
use App\Modules\Sms\Support\OtpCode;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Throwable;

final class PhoneOtpService
{
    private const int TTL_MINUTES = 10;

    private const int MAX_ATTEMPTS = 5;

    private const int RESEND_AFTER_SECONDS = 60;

    private const int DAY_IN_SECONDS = 86400;

    public function __construct(private readonly SmsService $sms) {}

    public function secondsUntilResend(string $phone, string $purpose): int
    {
        $sentAt = Cache::get($this->key($phone, $purpose, 'sent'));

        return $sentAt === null ? 0 : max(0, self::RESEND_AFTER_SECONDS - (time() - (int) $sentAt));
    }

    public function allowSend(string $phone): bool
    {
        $limits = [
            "otp:day:phone:{$phone}" => (int) config('docora.otp.daily_per_phone'),
            'otp:day:ip:'.request()->ip() => (int) config('docora.otp.daily_per_ip'),
        ];

        foreach ($limits as $key => $max) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                return false;
            }
        }

        foreach (array_keys($limits) as $key) {
            RateLimiter::hit($key, self::DAY_IN_SECONDS);
        }

        return true;
    }

    public function issue(string $phone, string $purpose, string $label, bool $deliver = true): void
    {
        if (! $this->allowSend($phone)) {
            throw ValidationException::withMessages(['phone' => __('sms::messages.otp_daily_limit')]);
        }

        Cache::put($this->key($phone, $purpose, 'sent'), time(), now()->addSeconds(self::RESEND_AFTER_SECONDS));

        if (! $deliver) {
            return;
        }

        $code = OtpCode::generate();

        Cache::put($this->key($phone, $purpose, 'code'), ['hash' => $this->hash($phone, $purpose, $code), 'attempts' => 0], now()->addMinutes(self::TTL_MINUTES));

        try {
            $this->sms->sendNow($phone, SmsKind::Verification, config('app.name')." {$label} code: {$code}. It expires in ".self::TTL_MINUTES.' minutes.');
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    public function check(string $phone, string $purpose, string $code): bool
    {
        $key = $this->key($phone, $purpose, 'code');
        $entry = Cache::get($key);

        if ($entry === null || $entry['attempts'] >= self::MAX_ATTEMPTS) {
            return false;
        }

        if (hash_equals($entry['hash'], $this->hash($phone, $purpose, trim($code)))) {
            return true;
        }

        Cache::put($key, [...$entry, 'attempts' => $entry['attempts'] + 1], now()->addMinutes(self::TTL_MINUTES));

        return false;
    }

    public function consume(string $phone, string $purpose): void
    {
        Cache::forget($this->key($phone, $purpose, 'code'));
    }

    private function key(string $phone, string $purpose, string $part): string
    {
        return "otp:{$purpose}:{$part}:{$phone}";
    }

    private function hash(string $phone, string $purpose, string $code): string
    {
        return hash_hmac('sha256', "{$purpose}|{$phone}|{$code}", (string) config('app.key'));
    }
}
