<?php

declare(strict_types=1);

namespace App\Modules\Appointments\Data;

use App\Modules\Appointments\Enums\AppointmentStatus;
use App\Modules\Appointments\Enums\VisitType;
use App\Modules\Appointments\Models\Appointment;
use Spatie\LaravelData\Data;

final class AppointmentData extends Data
{
    public function __construct(
        public int $id,
        public string $reference,
        public int $doctor_id,
        public int $chamber_id,
        public ?string $chamber_name,
        public ?string $doctor_name,
        public string $patient_name,
        public string $patient_phone,
        public ?string $patient_email,
        public int $patient_age,
        public int $patient_age_months,
        public int $patient_age_days,
        public ?string $patient_dob,
        public string $patient_gender,
        public ?float $patient_weight,
        public ?float $patient_height,
        public ?string $patient_blood_group,
        public ?string $reason,
        public string $date,
        public int $session,
        public ?int $serial,
        public ?string $expected_time,
        public AppointmentStatus $status,
        public string $created_at,
        public VisitType $visit_type = VisitType::New,
        public int|string|null $serial_label = null,
        public ?int $follow_up_of_id = null,
    ) {}

    public static function fromModel(Appointment $appointment): self
    {
        return new self(
            id: $appointment->id,
            reference: $appointment->reference,
            doctor_id: $appointment->doctor_id,
            chamber_id: $appointment->chamber_id,
            chamber_name: $appointment->relationLoaded('chamber') ? $appointment->chamber->name : null,
            doctor_name: $appointment->relationLoaded('doctor') ? $appointment->doctor->fullName() : null,
            patient_name: $appointment->patient_name,
            patient_phone: $appointment->patient_phone,
            patient_email: $appointment->patient_email,
            patient_age: $appointment->patient_age,
            patient_age_months: $appointment->patient_age_months,
            patient_age_days: $appointment->patient_age_days,
            patient_dob: $appointment->patient_dob?->toDateString(),
            patient_gender: $appointment->patient_gender,
            patient_weight: $appointment->patient_weight,
            patient_height: $appointment->patient_height,
            patient_blood_group: $appointment->patient_blood_group,
            reason: $appointment->reason,
            date: $appointment->date->toDateString(),
            session: (int) ($appointment->session ?? 0),
            serial: $appointment->serial,
            expected_time: $appointment->expected_time ? substr($appointment->expected_time, 0, 5) : null,
            status: $appointment->status,
            created_at: $appointment->created_at->toIso8601String(),
            visit_type: $appointment->visit_type,
            serial_label: $appointment->serialLabel(),
            follow_up_of_id: $appointment->follow_up_of_id,
        );
    }
}
