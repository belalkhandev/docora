<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Enums;

enum AgeBand: string
{
    case Adult = 'adult';
    case Child = 'child';

    private const int ADULT_FROM_YEARS = 12;

    public static function fromYears(?int $years): self
    {
        return $years !== null && $years < self::ADULT_FROM_YEARS ? self::Child : self::Adult;
    }
}
