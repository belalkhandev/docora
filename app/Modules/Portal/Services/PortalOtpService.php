<?php

namespace App\Modules\Portal\Services;

use App\Modules\Sms\Services\PhoneOtpService;
use App\Modules\Sms\Support\OtpCode;
use Illuminate\Support\Facades\RateLimiter;

final class PortalOtpService
{
    private const string PURPOSE = 'portal';

    private const int REVIEW_ATTEMPTS = 10;

    private const int HOUR_IN_SECONDS = 3600;

    public function __construct(private readonly PhoneOtpService $otp) {}

    public function secondsUntilResend(string $phone): int
    {
        return $this->otp->secondsUntilResend($phone, self::PURPOSE);
    }

    /** Any number gets a code: a new patient signs in first and books the first visit afterwards. */
    public function issue(string $phone): void
    {
        if ($this->isReviewer($phone)) {
            return;
        }

        $this->otp->issue($phone, self::PURPOSE, 'patient login');
    }

    public function verify(string $phone, string $code): bool
    {
        if ($this->isReviewer($phone)) {
            return RateLimiter::attempt('otp:review', self::REVIEW_ATTEMPTS, fn (): bool => hash_equals((string) config('docora.otp.review_code'), trim($code)), self::HOUR_IN_SECONDS) === true;
        }

        if (! $this->otp->check($phone, self::PURPOSE, $code)) {
            return false;
        }

        $this->otp->consume($phone, self::PURPOSE);

        return true;
    }

    /** Off unless both the number and a full code are set. No SMS goes to this number. */
    private function isReviewer(string $phone): bool
    {
        return $phone === config('docora.otp.review_phone') && preg_match('/^\d{'.OtpCode::LENGTH.'}$/', (string) config('docora.otp.review_code')) === 1;
    }
}
