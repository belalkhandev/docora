<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Data;

use App\Modules\Prescriptions\Models\Patient;
use App\Modules\Prescriptions\Support\AgeLabel;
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
        public ?string $date_of_birth,
        public ?string $height,
        public array $allergies,
        public array $conditions,
        public ?string $email,
        public ?string $city,
        public ?string $address,
        public ?string $guardian_name,
        public ?string $guardian_phone,
        public ?string $notes,
    ) {}

    public static function fromModel(Patient $patient): self
    {
        return new self(
            $patient->id,
            $patient->code,
            $patient->name,
            $patient->phone,
            $patient->date_of_birth ? AgeLabel::from($patient->date_of_birth) : $patient->age,
            $patient->gender,
            $patient->weight,
            $patient->blood_group,
            $patient->date_of_birth?->toDateString(),
            $patient->height,
            $patient->allergies ?? [],
            $patient->conditions ?? [],
            $patient->email,
            $patient->city,
            $patient->address,
            $patient->guardian_name,
            $patient->guardian_phone,
            $patient->notes,
        );
    }
}
