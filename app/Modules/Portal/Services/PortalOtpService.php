<?php

declare(strict_types=1);

namespace App\Modules\Portal\Services;

use App\Modules\Prescriptions\Models\Patient;
use App\Modules\Sms\Services\PhoneOtpService;

final class PortalOtpService
{
    private const string PURPOSE = 'portal';

    public function __construct(private readonly PhoneOtpService $otp) {}

    public function secondsUntilResend(string $phone): int
    {
        return $this->otp->secondsUntilResend($phone, self::PURPOSE);
    }

    /**
     * Sends a code only when the number belongs to a patient; the caller reveals nothing either way.
     */
    public function issue(string $phone): void
    {
        $this->otp->issue($phone, self::PURPOSE, 'patient login', Patient::query()->where('phone', $phone)->exists());
    }

    public function verify(string $phone, string $code): bool
    {
        if (! $this->otp->check($phone, self::PURPOSE, $code)) {
            return false;
        }

        $this->otp->consume($phone, self::PURPOSE);

        return true;
    }
}
