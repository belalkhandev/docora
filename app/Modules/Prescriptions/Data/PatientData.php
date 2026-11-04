<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Data;

use App\Modules\Prescriptions\Models\Patient;
use Spatie\LaravelData\Data;

final class PatientData extends Data
{
    public function __construct(
        public int $id,
        public string $code,
        public string $name,
        public ?string $phone,
        public ?string $age,
        public string $gender,
        public ?string $weight,
        public ?string $blood_group,
    ) {}

    public static function fromModel(Patient $patient): self
    {
        return new self(
            $patient->id,
            $patient->code,
            $patient->name,
            $patient->phone,
            $patient->age,
            $patient->gender,
            $patient->weight,
            $patient->blood_group,
        );
    }
}
