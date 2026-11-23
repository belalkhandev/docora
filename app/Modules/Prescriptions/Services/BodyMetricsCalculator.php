<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Services;

use App\Modules\Prescriptions\Enums\ActivityLevel;
use App\Modules\Prescriptions\Support\BodyMetrics;

final class BodyMetricsCalculator
{
    public const float IDEAL_BMI = 22.0;

    public function calculate(?float $weightKg, ?float $heightCm, ?int $age, ?string $gender, ?ActivityLevel $activity, int $extraCalories = 0): BodyMetrics
    {
        if (! $this->positive($heightCm)) {
            return new BodyMetrics;
        }

        $meters = $heightCm / 100;
        $bmr = $this->positive($weightKg) && $age !== null ? $this->bmr($weightKg, $heightCm, $age, $gender) : null;
        $tdee = $bmr !== null && $activity !== null ? (int) round($bmr * $activity->factor()) : null;
        $bmi = $this->positive($weightKg) ? round($weightKg / ($meters ** 2), 1) : null;

        return new BodyMetrics(
            bmi: $bmi,
            bmiCategory: $bmi === null ? null : $this->category($bmi),
            bsa: $this->positive($weightKg) ? round(sqrt($heightCm * $weightKg / 3600), 2) : null,
            bmr: $bmr,
            tdee: $tdee,
            idealWeightKg: round(self::IDEAL_BMI * $meters ** 2, 1),
            idealBmi: self::IDEAL_BMI,
            targetCalories: $tdee === null ? null : max(0, $tdee + $extraCalories),
        );
    }

    private function bmr(float $weightKg, float $heightCm, int $age, ?string $gender): int
    {
        $base = 10 * $weightKg + 6.25 * $heightCm - 5 * $age;

        return (int) round($base + match ($gender) {
            'male' => 5,
            'female' => -161,
            default => -78,
        });
    }

    private function category(float $bmi): string
    {
        return match (true) {
            $bmi < 18.5 => 'Underweight',
            $bmi < 25 => 'Normal',
            $bmi < 30 => 'Overweight',
            default => 'Obese',
        };
    }

    private function positive(?float $value): bool
    {
        return $value !== null && $value > 0;
    }
}
