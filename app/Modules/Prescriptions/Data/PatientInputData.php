<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Data;

use Spatie\LaravelData\Data;

final class PatientInputData extends Data
{
    public function __construct(
        public string $name,
        public string $gender,
        public ?string $phone = null,
        public ?string $age = null,
        public ?string $weight = null,
        public ?string $blood_group = null,
    ) {}

    public static function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'gender' => ['required', 'in:female,male,other'],
            'phone' => ['nullable', 'regex:/^\+?[0-9\s\-]{10,18}$/'],
            'age' => ['nullable', 'string', 'max:30'],
            'weight' => ['nullable', 'string', 'max:10'],
            'blood_group' => ['nullable', 'in:A+,A-,B+,B-,AB+,AB-,O+,O-'],
        ];
    }
}
