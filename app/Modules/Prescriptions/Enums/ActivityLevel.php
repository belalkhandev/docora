<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Enums;

enum ActivityLevel: string
{
    case Sedentary = 'sedentary';
    case Light = 'light';
    case Moderate = 'moderate';
    case Very = 'very';
    case Extra = 'extra';

    public function factor(): float
    {
        return match ($this) {
            self::Sedentary => 1.2,
            self::Light => 1.375,
            self::Moderate => 1.55,
            self::Very => 1.725,
            self::Extra => 1.9,
        };
    }
}
