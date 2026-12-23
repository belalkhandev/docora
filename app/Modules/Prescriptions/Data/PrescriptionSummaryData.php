<?php

namespace App\Modules\Prescriptions\Data;

use App\Modules\Prescriptions\Enums\RxStatus;
use App\Modules\Prescriptions\Models\Prescription;
use Spatie\LaravelData\Data;

final class PrescriptionSummaryData extends Data
{
    public function __construct(
        public int $id,
        public ?string $number,
        public RxStatus $status,
        public int $revision,
        public array $patient,
        public array $diagnoses,
        public string $date,
        public ?string $chamber_name,
        public string $created_at,
        public ?string $finalized_at,
        public ?string $follow_up_date,
        public ?int $follow_up_of_id,
        public ?string $follow_up_of_number,
        public ?int $follow_up_id,
        public ?string $submitted_at = null,
    ) {}

    public static function fromModel(Prescription $prescription, bool $withChamber = false, ?int $followUpId = null): self
    {
        return new self(
            id: $prescription->id,
            number: $prescription->number,
            status: $prescription->status,
            revision: $prescription->revision,
            patient: [
                'id' => $prescription->patient_id,
                'name' => $prescription->patient->name,
                'code' => $prescription->patientRecord()->code,
                'phone' => $prescription->patient->phone,
                'age' => $prescription->patient->age,
                'gender' => $prescription->patient->gender,
            ],
            diagnoses: $prescription->diagnoses->map(fn ($row): string => $row->diagnosis->label())->all(),
            date: $prescription->date->toDateString(),
            chamber_name: $withChamber ? $prescription->chamber?->name : null,
            created_at: $prescription->created_at->toIso8601String(),
            finalized_at: $prescription->finalized_at?->toIso8601String(),
            follow_up_date: $prescription->follow_up_date?->toDateString(),
            follow_up_of_id: $prescription->follow_up_of_id,
            follow_up_of_number: $prescription->relationLoaded('followUpOf') ? $prescription->followUpOf?->number : null,
            follow_up_id: $followUpId,
            submitted_at: $prescription->submitted_at?->toIso8601String(),
        );
    }
}
