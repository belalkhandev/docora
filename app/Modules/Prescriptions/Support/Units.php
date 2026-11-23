<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Support;

final class Units
{
    private const float POUNDS_PER_KG = 2.2046226218;

    private const float CM_PER_INCH = 2.54;

    public static function kg(?float $value, string $unit): ?float
    {
        return $value === null ? null : ($unit === 'lb' ? $value / self::POUNDS_PER_KG : $value);
    }

    public static function cm(?float $value, string $unit): ?float
    {
        return $value === null ? null : ($unit === 'in' ? $value * self::CM_PER_INCH : $value);
    }

    public static function fromKg(?float $value, string $unit): ?float
    {
        return $value === null ? null : ($unit === 'lb' ? $value * self::POUNDS_PER_KG : $value);
    }
}
