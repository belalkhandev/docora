<?php

declare(strict_types=1);

namespace App\Modules\Appointments\Services;

use App\Modules\Ai\Models\AppSetting;
use App\Modules\Auth\Models\User;
use App\Modules\Sms\Services\PhoneOtpService;
use App\Modules\Sms\Support\SmsNumbers;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

final readonly class BookingGuard
{
    private const string OTP_PURPOSE = 'booking';

    private const string SETTING = 'booking.otp_required';

    private const int DAY_IN_SECONDS = 86400;

    public function __construct(private PhoneOtpService $otp) {}

    public function otpRequired(): bool
    {
        $stored = AppSetting::query()->where('key', self::SETTING)->value('value');

        return $stored === null ? (bool) config('docora.booking.otp_required') : (bool) json_decode((string) $stored, true);
    }

    public function setOtpRequired(bool $required): void
    {
        AppSetting::query()->updateOrCreate(['key' => self::SETTING], ['value' => json_encode($required)]);
    }

    public function sendCode(string $phone): int
    {
        $number = $this->bangladeshNumber($phone);
        $wait = $this->otp->secondsUntilResend($number, self::OTP_PURPOSE);

        if ($wait > 0) {
            throw ValidationException::withMessages(['patient_phone' => __('sms::messages.otp_wait', ['seconds' => $wait])]);
        }

        $this->otp->issue($number, self::OTP_PURPOSE, 'booking');

        return $this->otp->secondsUntilResend($number, self::OTP_PURPOSE);
    }

    public function protect(string $phone, ?User $user, ?string $code, callable $book): mixed
    {
        $limits = $this->limits($phone);

        foreach ($limits as $key => $max) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                throw ValidationException::withMessages(['patient_phone' => __('appointments::messages.daily_limit')]);
            }
        }

        $verifiedNumber = $this->codeNeeded($phone, $user) ? $this->checkCode($phone, $code) : null;
        $result = $book();

        foreach (array_keys($limits) as $key) {
            RateLimiter::hit($key, self::DAY_IN_SECONDS);
        }

        if ($verifiedNumber !== null) {
            $this->otp->consume($verifiedNumber, self::OTP_PURPOSE);
        }

        return $result;
    }

    private function limits(string $phone): array
    {
        return [
            "booking:day:phone:{$phone}" => (int) config('docora.booking.daily_per_phone'),
            'booking:day:ip:'.request()->ip() => (int) config('docora.booking.daily_per_ip'),
        ];
    }

    private function codeNeeded(string $phone, ?User $user): bool
    {
        if (! $this->otpRequired()) {
            return false;
        }

        return $user === null || $user->phone_verified_at === null || SmsNumbers::normalize((string) $user->phone) !== SmsNumbers::normalize($phone);
    }

    private function checkCode(string $phone, ?string $code): string
    {
        $number = $this->bangladeshNumber($phone);

        if (blank($code)) {
            throw ValidationException::withMessages(['otp_code' => __('sms::messages.otp_required')]);
        }

        if (! $this->otp->check($number, self::OTP_PURPOSE, (string) $code)) {
            throw ValidationException::withMessages(['otp_code' => __('sms::messages.otp_wrong')]);
        }

        return $number;
    }

    private function bangladeshNumber(string $phone): string
    {
        return SmsNumbers::normalize($phone)
            ?? throw ValidationException::withMessages(['patient_phone' => __('sms::messages.otp_phone')]);
    }
}
