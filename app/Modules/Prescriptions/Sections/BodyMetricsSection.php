<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Sections;

use App\Modules\Prescriptions\Enums\ActivityLevel;
use App\Modules\Prescriptions\Models\Prescription;
use App\Modules\Prescriptions\Models\PrescriptionBodyMetric;
use App\Modules\Prescriptions\Services\BodyMetricsCalculator;
use App\Modules\Prescriptions\Support\AgeYears;
use App\Modules\Prescriptions\Support\RxDefaults;
use App\Modules\Prescriptions\Support\Units;

final readonly class BodyMetricsSection implements CarriesForward
{
    private const string FORMULA = 'mifflin-st-jeor';

    public function __construct(private BodyMetricsCalculator $calculator) {}

    public function relations(): array
    {
        return ['bodyMetrics'];
    }

    public function write(Prescription $prescription, array $content): void
    {
        PrescriptionBodyMetric::query()->where('prescription_id', $prescription->id)->delete();

        $vitals = [...RxDefaults::content()['vitals'], ...($content['vitals'] ?? [])];
        $inputs = [...RxDefaults::content()['bodyMetrics'], ...($content['bodyMetrics'] ?? [])];
        $activity = ActivityLevel::tryFrom((string) $inputs['activity_level']);
        $extra = is_numeric($inputs['extra_calories']) ? (int) $inputs['extra_calories'] : null;
        $weight = Units::kg($this->number($vitals['weight']), (string) $vitals['weight_unit']);
        $height = Units::cm($this->number($vitals['height']), (string) $vitals['height_unit']);

        if ($activity === null && $extra === null && $weight === null && $height === null) {
            return;
        }

        $prescription->loadMissing('patient:id,date_of_birth,age,gender');
        $patient = $prescription->patient;

        $metrics = $this->calculator->calculate(
            $weight,
            $height,
            $patient === null ? null : AgeYears::of($patient, $prescription->date),
            $patient?->gender,
            $activity,
            $extra ?? 0,
        );

        PrescriptionBodyMetric::query()->insert([
            'prescription_id' => $prescription->id,
            'activity_level' => $activity?->value,
            'extra_calories' => $extra,
            'bmi' => $metrics->bmi,
            'bmi_category' => $metrics->bmiCategory,
            'bsa' => $metrics->bsa,
            'bmr' => $metrics->bmr,
            'tdee' => $metrics->tdee,
            'ideal_weight' => $metrics->idealWeightKg,
            'ideal_weight_unit' => $inputs['ideal_weight_unit'] === 'lb' ? 'lb' : 'kg',
            'ideal_bmi' => $metrics->idealBmi,
            'target_calories' => $metrics->targetCalories,
            'formula' => self::FORMULA,
        ]);
    }

    public function read(Prescription $prescription): array
    {
        $row = $prescription->bodyMetrics;

        if ($row === null) {
            return [];
        }

        $ideal = Units::fromKg($row->ideal_weight === null ? null : (float) $row->ideal_weight, $row->ideal_weight_unit);

        return ['bodyMetrics' => [
            'activity_level' => $row->activity_level ?? '',
            'extra_calories' => (string) $row->extra_calories,
            'bmi' => (string) $row->bmi,
            'bmi_category' => $row->bmi_category ?? '',
            'bsa' => (string) $row->bsa,
            'bmr' => (string) $row->bmr,
            'tdee' => (string) $row->tdee,
            'ideal_weight' => $ideal === null ? '' : number_format($ideal, 1, '.', ''),
            'ideal_weight_unit' => $row->ideal_weight_unit,
            'ideal_bmi' => (string) $row->ideal_bmi,
            'target_calories' => (string) $row->target_calories,
        ]];
    }

    private function number(mixed $value): ?float
    {
        $value = trim((string) $value);

        return is_numeric($value) ? (float) $value : null;
    }
}
