<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Support;

use Carbon\CarbonInterface;

final class AgeLabel
{
    public static function from(CarbonInterface $birth, ?CarbonInterface $today = null): string
    {
        $diff = $birth->copy()->startOfDay()->diff(($today ?? now())->copy()->startOfDay());
        $years = $diff->y;
        $months = $diff->m;
        $days = $diff->d;

        if ($years > 0) {
            return $months > 0 ? "{$years}y {$months}m" : "{$years}y";
        }

        if ($months > 0) {
            return $days > 0 ? "{$months}m {$days}d" : "{$months}m";
        }

        return "{$days}d";
    }
}
