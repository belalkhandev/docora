<?php

declare(strict_types=1);

namespace App\Modules\Portal\Services;

use App\Modules\Prescriptions\Models\Patient;
use App\Modules\Sms\Enums\SmsKind;
use App\Modules\Sms\Services\SmsService;
use Illuminate\Support\Facades\Cache;
use Throwable;

final class PortalOtpService
{
    private const int TTL_MINUTES = 10;

    private const int MAX_ATTEMPTS = 5;

    private const int RESEND_AFTER_SECONDS = 60;

    private const string FIXED_CODE = '123456';

    public function __construct(private readonly SmsService $sms) {}

    public function secondsUntilResend(string $phone): int
    {
        $sentAt = Cache::get($this->key($phone, 'sent'));

        return $sentAt === null ? 0 : max(0, self::RESEND_AFTER_SECONDS - (time() - (int) $sentAt));
    }

    /**
     * Sends a code only when the number belongs to a patient; the caller reveals nothing either way.
     */
    public function issue(string $phone): void
    {
        Cache::put($this->key($phone, 'sent'), time(), now()->addSeconds(self::RESEND_AFTER_SECONDS));

        if (! Patient::query()->where('phone', $phone)->exists()) {
            return;
        }

        $code = app()->isProduction()
            ? str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT)
            : self::FIXED_CODE;

        Cache::put($this->key($phone, 'code'), ['hash' => $this->hash($phone, $code), 'attempts' => 0], now()->addMinutes(self::TTL_MINUTES));

        try {
            $this->sms->sendNow($phone, SmsKind::Verification, config('app.name')." patient login code: {$code}. It expires in ".self::TTL_MINUTES.' minutes.');
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    public function verify(string $phone, string $code): bool
    {
        $entry = Cache::get($this->key($phone, 'code'));

        if ($entry === null || $entry['attempts'] >= self::MAX_ATTEMPTS) {
            return false;
        }

        if (! hash_equals($entry['hash'], $this->hash($phone, trim($code)))) {
            Cache::put($this->key($phone, 'code'), [...$entry, 'attempts' => $entry['attempts'] + 1], now()->addMinutes(self::TTL_MINUTES));

            return false;
        }

        Cache::forget($this->key($phone, 'code'));

        return true;
    }

    private function key(string $phone, string $part): string
    {
        return "portal:otp:{$part}:{$phone}";
    }

    private function hash(string $phone, string $code): string
    {
        return hash_hmac('sha256', "{$phone}|{$code}", (string) config('app.key'));
    }
}
