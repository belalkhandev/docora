<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Data;

use Spatie\LaravelData\Data;

final class StartInputData extends Data
{
    public function __construct(
        public ?int $patient_id = null,
        public ?int $appointment_id = null,
        public ?int $chamber_id = null,
    ) {}

    public static function rules(): array
    {
        return [
            'patient_id' => ['nullable', 'integer', 'required_without:appointment_id'],
            'appointment_id' => ['nullable', 'integer', 'required_without:patient_id'],
            'chamber_id' => ['nullable', 'integer'],
        ];
    }
}
