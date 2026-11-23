<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Support;

final readonly class BodyMetrics
{
    public function __construct(
        public ?float $bmi = null,
        public ?string $bmiCategory = null,
        public ?float $bsa = null,
        public ?int $bmr = null,
        public ?int $tdee = null,
        public ?float $idealWeightKg = null,
        public ?float $idealBmi = null,
        public ?int $targetCalories = null,
    ) {}
}
