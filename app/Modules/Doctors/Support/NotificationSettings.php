<?php

declare(strict_types=1);

namespace App\Modules\Doctors\Support;

final readonly class NotificationSettings
{
    public const int MAX_DAYS_BEFORE = 7;

    public const string REMIND_DAY_BEFORE = 'day_before';

    public const string REMIND_SAME_DAY = 'same_day';

    public const array REMINDER_TIMINGS = [self::REMIND_DAY_BEFORE, self::REMIND_SAME_DAY];

    public function __construct(
        public bool $appointmentSms = true,
        public bool $appointmentEmail = true,
        public bool $followUpSms = false,
        public bool $followUpEmail = false,
        public int $followUpDaysBefore = 1,
        public bool $reminderSms = false,
        public string $reminderTiming = self::REMIND_DAY_BEFORE,
        public bool $prescriptionSms = true,
    ) {}

    public static function from(?array $stored): self
    {
        $stored ??= [];
        $timing = (string) ($stored['reminder_timing'] ?? self::REMIND_DAY_BEFORE);

        return new self(
            appointmentSms: (bool) ($stored['appointment_sms'] ?? true),
            appointmentEmail: (bool) ($stored['appointment_email'] ?? true),
            followUpSms: (bool) ($stored['follow_up_sms'] ?? false),
            followUpEmail: (bool) ($stored['follow_up_email'] ?? false),
            followUpDaysBefore: max(0, min(self::MAX_DAYS_BEFORE, (int) ($stored['follow_up_days_before'] ?? 1))),
            reminderSms: (bool) ($stored['reminder_sms'] ?? false),
            reminderTiming: in_array($timing, self::REMINDER_TIMINGS, true) ? $timing : self::REMIND_DAY_BEFORE,
            prescriptionSms: (bool) ($stored['prescription_sms'] ?? true),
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
            'reminder_sms' => $this->reminderSms,
            'reminder_timing' => $this->reminderTiming,
            'prescription_sms' => $this->prescriptionSms,
        ];
    }
}
