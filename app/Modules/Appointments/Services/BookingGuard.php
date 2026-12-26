<?php

namespace App\Modules\Appointments\Services;

use App\Modules\Ai\Models\AppSetting;
use App\Modules\Auth\Models\User;
use App\Modules\Sms\Services\PhoneOtpService;
use App\Modules\Sms\Support\SmsNumbers;
use Illuminate\Support\Arr;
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
        $this->assertWithin($limits);

        $verifiedNumber = $this->codeNeeded($phone, $user) ? $this->checkCode($phone, $code) : null;
        $result = $book();
        $this->count($limits);

        if ($verifiedNumber !== null) {
            $this->otp->consume($verifiedNumber, self::OTP_PURPOSE);
        }

        return $result;
    }

    /** For a number that has already proved itself with a code. Phones on one mobile network share an address, so only the number counts. */
    public function protectVerified(string $phone, callable $book): mixed
    {
        $limits = Arr::only($this->limits($phone), $this->phoneKey($phone));
        $this->assertWithin($limits);
        $result = $book();
        $this->count($limits);

        return $result;
    }

    private function assertWithin(array $limits): void
    {
        foreach ($limits as $key => $max) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                throw ValidationException::withMessages(['patient_phone' => __('appointments::messages.daily_limit')]);
            }
        }
    }

    private function count(array $limits): void
    {
        foreach (array_keys($limits) as $key) {
            RateLimiter::hit($key, self::DAY_IN_SECONDS);
        }
    }

    private function phoneKey(string $phone): string
    {
        return "booking:day:phone:{$phone}";
    }

    private function limits(string $phone): array
    {
        return [
            $this->phoneKey($phone) => (int) config('docora.booking.daily_per_phone'),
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
