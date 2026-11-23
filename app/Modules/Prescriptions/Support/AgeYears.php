<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Support;

use App\Modules\Prescriptions\Models\Patient;
use Carbon\CarbonInterface;

final class AgeYears
{
    public static function of(Patient $patient, CarbonInterface $on): ?int
    {
        if ($patient->date_of_birth !== null) {
            return max(0, (int) $patient->date_of_birth->diffInYears($on));
        }

        if (preg_match('/^(\d+)\s*y/i', (string) $patient->age, $match) === 1) {
            return (int) $match[1];
        }

        return $patient->age === null || $patient->age === '' ? null : 0;
    }
}
