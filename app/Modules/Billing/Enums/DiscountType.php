<?php

declare(strict_types=1);

namespace App\Modules\Billing\Enums;

enum DiscountType: string
{
    case Percent = 'percent';
    case Fixed = 'fixed';
    case Free = 'free';

    public function apply(float $base, ?float $value): float
    {
        $final = match ($this) {
            self::Percent => $base * (1 - ((float) $value) / 100),
            self::Fixed => $base - (float) $value,
            self::Free => 0.0,
        };

        return round(max(0.0, min($base, $final)), 2);
    }
}
