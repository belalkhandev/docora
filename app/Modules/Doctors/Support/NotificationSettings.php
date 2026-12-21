<?php

declare(strict_types=1);

namespace App\Modules\Doctors\Support;

use App\Modules\Sms\Enums\SmsKind;

final readonly class NotificationSettings
{
    public const int MAX_DAYS_BEFORE = 7;

    public const string REMIND_DAY_BEFORE = 'day_before';

    public const string REMIND_SAME_DAY = 'same_day';

    public const array REMINDER_TIMINGS = [self::REMIND_DAY_BEFORE, self::REMIND_SAME_DAY];

    public const array SMS_SWITCHES = ['sms_enabled', 'received_sms', 'confirmed_sms', 'rescheduled_sms', 'cancelled_sms', 'reminder_sms', 'follow_up_sms', 'prescription_sms'];

    public function __construct(
        public bool $smsEnabled = true,
        public bool $receivedSms = true,
        public bool $confirmedSms = true,
        public bool $rescheduledSms = true,
        public bool $cancelledSms = true,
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
        $appointmentSms = (bool) ($stored['appointment_sms'] ?? true);

        return new self(
            smsEnabled: (bool) ($stored['sms_enabled'] ?? true),
            receivedSms: (bool) ($stored['received_sms'] ?? $appointmentSms),
            confirmedSms: (bool) ($stored['confirmed_sms'] ?? $appointmentSms),
            rescheduledSms: (bool) ($stored['rescheduled_sms'] ?? $appointmentSms),
            cancelledSms: (bool) ($stored['cancelled_sms'] ?? $appointmentSms),
            appointmentEmail: (bool) ($stored['appointment_email'] ?? true),
            followUpSms: (bool) ($stored['follow_up_sms'] ?? false),
            followUpEmail: (bool) ($stored['follow_up_email'] ?? false),
            followUpDaysBefore: max(0, min(self::MAX_DAYS_BEFORE, (int) ($stored['follow_up_days_before'] ?? 1))),
            reminderSms: (bool) ($stored['reminder_sms'] ?? false),
            reminderTiming: in_array($timing, self::REMINDER_TIMINGS, true) ? $timing : self::REMIND_DAY_BEFORE,
            prescriptionSms: (bool) ($stored['prescription_sms'] ?? true),
        );
    }

    public function sends(SmsKind $kind): bool
    {
        return $this->smsEnabled && match ($kind) {
            SmsKind::Received => $this->receivedSms,
            SmsKind::Confirmed => $this->confirmedSms,
            SmsKind::Rescheduled => $this->rescheduledSms,
            SmsKind::Cancelled => $this->cancelledSms,
            SmsKind::Reminder => $this->reminderSms,
            SmsKind::FollowUp => $this->followUpSms,
            SmsKind::Prescription => $this->prescriptionSms,
            default => true,
        };
    }

    /** @return array<string, bool|int|string> */
    public function smsSwitches(): array
    {
        return array_intersect_key($this->toArray(), array_flip([...self::SMS_SWITCHES, 'reminder_timing', 'follow_up_days_before']));
    }

    public function toArray(): array
    {
        return [
            'sms_enabled' => $this->smsEnabled,
            'received_sms' => $this->receivedSms,
            'confirmed_sms' => $this->confirmedSms,
            'rescheduled_sms' => $this->rescheduledSms,
            'cancelled_sms' => $this->cancelledSms,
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
