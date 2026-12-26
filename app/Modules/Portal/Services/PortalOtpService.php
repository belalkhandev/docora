<?php

namespace App\Modules\Portal\Services;

use App\Modules\Sms\Services\PhoneOtpService;

final class PortalOtpService
{
    private const string PURPOSE = 'portal';

    public function __construct(private readonly PhoneOtpService $otp, private readonly PortalRecords $records) {}

    public function secondsUntilResend(string $phone): int
    {
        return $this->otp->secondsUntilResend($phone, self::PURPOSE);
    }

    /**
     * Sends a code only when there is something to show for the number; the caller reveals nothing either way.
     */
    public function issue(string $phone): void
    {
        $this->otp->issue($phone, self::PURPOSE, 'patient login', $this->records->exist($phone));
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
