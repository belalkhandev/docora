<?php

namespace App\Modules\Doctors\Enums;

enum DoctorType: string
{
    case Medical = 'medical';
    case Dental = 'dental';

    public function label(): string
    {
        return match ($this) {
            self::Medical => 'Medical',
            self::Dental => 'Dental',
        };
    }
}
