<?php

declare(strict_types=1);

namespace App\Modules\Doctors\Support;

final readonly class NotificationSettings
{
    public const int MAX_DAYS_BEFORE = 7;

    public function __construct(
        public bool $appointmentSms = true,
        public bool $appointmentEmail = true,
        public bool $followUpSms = false,
        public bool $followUpEmail = false,
        public int $followUpDaysBefore = 1,
    ) {}

    public static function from(?array $stored): self
    {
        $stored ??= [];

        return new self(
            appointmentSms: (bool) ($stored['appointment_sms'] ?? true),
            appointmentEmail: (bool) ($stored['appointment_email'] ?? true),
            followUpSms: (bool) ($stored['follow_up_sms'] ?? false),
            followUpEmail: (bool) ($stored['follow_up_email'] ?? false),
            followUpDaysBefore: max(0, min(self::MAX_DAYS_BEFORE, (int) ($stored['follow_up_days_before'] ?? 1))),
        );
    }

    public function toArray(): array
    {
        return [
            'appointment_sms' => $this->appointmentSms,
            'appointment_email' => $this->appointmentEmail,
            'follow_up_sms' => $this->followUpSms,
            'follow_up_email' => $this->followUpEmail,
            'follow_up_days_before' => $this->followUpDaysBefore,
        ];
    }
}
