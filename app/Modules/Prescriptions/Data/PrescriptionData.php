<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Data;

use App\Modules\Prescriptions\Enums\RxStatus;
use App\Modules\Prescriptions\Models\Prescription;
use App\Modules\Prescriptions\Support\RxDefaults;
use Spatie\LaravelData\Data;

final class PrescriptionData extends Data
{
    public function __construct(
        public int $id,
        public ?string $number,
        public RxStatus $status,
        public int $revision,
        public int $lock_version,
        public PatientData $patient,
        public ?int $appointment_id,
        public ?int $chamber_id,
        public string $date,
        public array $content,
        public string $created_at,
        public ?string $finalized_at,
        public ?string $void_reason,
        public ?int $amends_id,
        public ?int $follow_up_of_id,
        public bool $locked,
        public ?string $submitted_at = null,
        public ?string $ref = null,
        public ?string $verify_url = null,
    ) {}

    public static function fromModel(Prescription $prescription): self
    {
        return new self(
            id: $prescription->id,
            number: $prescription->number,
            status: $prescription->status,
            revision: $prescription->revision,
            lock_version: $prescription->lock_version,
            patient: PatientData::fromModel($prescription->patientRecord()),
            appointment_id: $prescription->appointment_id,
            chamber_id: $prescription->chamber_id,
            date: $prescription->date->toDateString(),
            content: RxDefaults::expose($prescription->content),
            created_at: $prescription->created_at->toIso8601String(),
            finalized_at: $prescription->finalized_at?->toIso8601String(),
            void_reason: $prescription->void_reason,
            amends_id: $prescription->amends_id,
            follow_up_of_id: $prescription->follow_up_of_id,
            locked: $prescription->isLocked(),
            submitted_at: $prescription->submitted_at?->toIso8601String(),
            ref: $prescription->getAttribute('ref'),
            verify_url: $prescription->verifyUrl(),
        );
    }
}
