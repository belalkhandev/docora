<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Enums;

enum DurationType: string
{
    case Day = 'day';
    case Week = 'week';
    case Month = 'month';
    case Year = 'year';
    case Once = 'once';
    case Continue = 'continue';
    case Custom = 'custom';

    public function isCounted(): bool
    {
        return in_array($this, [self::Day, self::Week, self::Month, self::Year], true);
    }
}
