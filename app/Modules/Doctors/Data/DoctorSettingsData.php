<?php

declare(strict_types=1);

namespace App\Modules\Doctors\Data;

use App\Modules\Doctors\Support\NotificationSettings;
use Illuminate\Validation\Rule;
use Spatie\LaravelData\Data;

final class DoctorSettingsData extends Data
{
    public function __construct(
        public bool $accepts_appointments,
        public ?bool $sms_enabled = null,
        public ?bool $received_sms = null,
        public ?bool $confirmed_sms = null,
        public ?bool $rescheduled_sms = null,
        public ?bool $cancelled_sms = null,
        public ?bool $appointment_email = null,
        public ?bool $follow_up_sms = null,
        public ?bool $follow_up_email = null,
        public ?int $follow_up_days_before = null,
        public ?bool $reminder_sms = null,
        public ?string $reminder_timing = null,
        public ?bool $prescription_sms = null,
    ) {}

    public static function rules(): array
    {
        return [
            'accepts_appointments' => ['required', 'boolean'],
            'sms_enabled' => ['nullable', 'boolean'],
            'received_sms' => ['nullable', 'boolean'],
            'confirmed_sms' => ['nullable', 'boolean'],
            'rescheduled_sms' => ['nullable', 'boolean'],
            'cancelled_sms' => ['nullable', 'boolean'],
            'appointment_email' => ['nullable', 'boolean'],
            'follow_up_sms' => ['nullable', 'boolean'],
            'follow_up_email' => ['nullable', 'boolean'],
            'follow_up_days_before' => ['nullable', 'integer', 'between:0,'.NotificationSettings::MAX_DAYS_BEFORE],
            'reminder_sms' => ['nullable', 'boolean'],
            'reminder_timing' => ['nullable', 'string', Rule::in(NotificationSettings::REMINDER_TIMINGS)],
            'prescription_sms' => ['nullable', 'boolean'],
        ];
    }

    public function notifications(): array
    {
        return array_filter([
            'sms_enabled' => $this->sms_enabled,
            'received_sms' => $this->received_sms,
            'confirmed_sms' => $this->confirmed_sms,
            'rescheduled_sms' => $this->rescheduled_sms,
            'cancelled_sms' => $this->cancelled_sms,
            'appointment_email' => $this->appointment_email,
            'follow_up_sms' => $this->follow_up_sms,
            'follow_up_email' => $this->follow_up_email,
            'follow_up_days_before' => $this->follow_up_days_before,
            'reminder_sms' => $this->reminder_sms,
            'reminder_timing' => $this->reminder_timing,
            'prescription_sms' => $this->prescription_sms,
        ], static fn (mixed $value): bool => $value !== null);
    }
}
