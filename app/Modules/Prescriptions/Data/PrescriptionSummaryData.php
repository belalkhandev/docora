<?php

declare(strict_types=1);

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
    ) {}

    public static function fromModel(Prescription $prescription, bool $withChamber = false): self
    {
        return new self(
            id: $prescription->id,
            number: $prescription->number,
            status: $prescription->status,
            revision: $prescription->revision,
            patient: [
                'name' => $prescription->patient->name,
                'code' => $prescription->patient->code,
                'phone' => $prescription->patient->phone,
                'age' => $prescription->patient->age,
                'gender' => $prescription->patient->gender,
            ],
            diagnoses: array_values(array_filter(array_column($prescription->content['diagnoses'] ?? [], 'text'))),
            date: $prescription->date->toDateString(),
            chamber_name: $withChamber ? $prescription->chamber?->name : null,
            created_at: $prescription->created_at->toIso8601String(),
            finalized_at: $prescription->finalized_at?->toIso8601String(),
        );
    }
}
