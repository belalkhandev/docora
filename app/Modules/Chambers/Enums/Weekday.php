<?php

declare(strict_types=1);

namespace App\Modules\Chambers\Enums;

enum Weekday: string
{
    case Saturday = 'saturday';
    case Sunday = 'sunday';
    case Monday = 'monday';
    case Tuesday = 'tuesday';
    case Wednesday = 'wednesday';
    case Thursday = 'thursday';
    case Friday = 'friday';

    public static function fromDate(\DateTimeInterface $date): self
    {
        return self::from(strtolower($date->format('l')));
    }
}
