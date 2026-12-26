<?php

namespace App\Modules\Appointments\Data;

use App\Modules\Appointments\Enums\AppointmentStatus;
use App\Modules\Appointments\Enums\VisitType;
use Illuminate\Validation\Rule;
use Spatie\LaravelData\Data;

final class AppointmentInputData extends Data
{
    public const array BLOOD_GROUPS = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];

    public function __construct(
        public int $chamber_id,
        public string $date,
        public string $patient_name,
        public string $patient_phone,
        public string $patient_gender,
        public int $patient_age = 0,
        public int $patient_age_months = 0,
        public int $patient_age_days = 0,
        public ?string $patient_dob = null,
        public ?float $patient_weight = null,
        public ?float $patient_height = null,
        public ?string $patient_blood_group = null,
        public ?string $reason = null,
        public ?AppointmentStatus $status = null,
        public ?int $session = null,
        public ?string $patient_email = null,
        public ?VisitType $visit_type = null,
        public ?int $follow_up_of_id = null,
    ) {}

    public static function rules(): array
    {
        return [
            'chamber_id' => ['required', 'integer', 'exists:chambers,id'],
            'date' => ['required', 'date_format:Y-m-d'],
            'patient_name' => ['required', 'string', 'max:120'],
            'patient_phone' => ['required', 'regex:/^\+?[0-9\s\-]{10,18}$/'],
            'patient_gender' => ['required', 'in:female,male,other'],
            'patient_age' => ['nullable', 'integer', 'between:0,120'],
            'patient_age_months' => ['nullable', 'integer', 'between:0,11'],
            'patient_age_days' => ['nullable', 'integer', 'between:0,30'],
            'patient_dob' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'patient_weight' => ['nullable', 'numeric', 'between:1,400'],
            'patient_height' => ['nullable', 'numeric', 'between:30,260'],
            'patient_blood_group' => ['nullable', 'in:'.implode(',', self::BLOOD_GROUPS)],
            'reason' => ['nullable', 'string', 'max:500'],
            'status' => ['nullable', 'in:pending,confirmed,completed,cancelled'],
            'session' => ['nullable', 'integer', 'between:0,2'],
            'patient_email' => ['nullable', 'email', 'max:150'],
            'visit_type' => ['nullable', Rule::enum(VisitType::class)],
            'follow_up_of_id' => ['nullable', 'integer'],
        ];
    }

    /** @return array<string, string> */
    public static function messages(): array
    {
        return ['patient_age.between' => "Enter the patient's age (0 to 120 years) or date of birth."];
    }

    public function normalizedPhone(): string
    {
        $digits = preg_replace('/\D/', '', $this->patient_phone) ?? '';

        if (str_starts_with($digits, '880') && strlen($digits) === 13) {
            return '0'.substr($digits, 3);
        }

        return $digits;
    }

    public function toModelAttributes(): array
    {
        return [
            'chamber_id' => $this->chamber_id,
            'patient_name' => $this->patient_name,
            'patient_phone' => $this->normalizedPhone(),
            'patient_email' => $this->patient_email ?: null,
            'patient_gender' => $this->patient_gender,
            'patient_age' => $this->patient_age,
            'patient_age_months' => $this->patient_age_months,
            'patient_age_days' => $this->patient_age_days,
            'patient_dob' => $this->patient_dob,
            'patient_weight' => $this->patient_weight,
            'patient_height' => $this->patient_height,
            'patient_blood_group' => $this->patient_blood_group,
            'reason' => $this->reason,
            'date' => $this->date,
            'session' => $this->session,
        ];
    }
}
