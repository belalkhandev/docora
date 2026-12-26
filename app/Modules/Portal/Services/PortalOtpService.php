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
     * The website sends a code only when there is something to show for the number; the caller reveals nothing either
     * way. In the app $anyone can sign in, because a new patient books their first visit there.
     */
    public function issue(string $phone, bool $anyone = false): void
    {
        $this->otp->issue($phone, self::PURPOSE, 'patient login', $anyone || $this->records->exist($phone));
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
