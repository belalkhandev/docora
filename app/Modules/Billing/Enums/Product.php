<?php

declare(strict_types=1);

namespace App\Modules\Billing\Enums;

enum Product: string
{
    case Profile = 'profile';
    case Appointments = 'appointments';
    case Prescriptions = 'prescriptions';

    public function label(): string
    {
        return match ($this) {
            self::Profile => 'Doctor profile',
            self::Appointments => 'Appointments',
            self::Prescriptions => 'Prescriptions + Appointments',
        };
    }

    /** @return list<string> */
    public function allowedTerms(): array
    {
        return $this === self::Profile ? ['lifetime', 'yearly'] : ['monthly'];
    }

    public function defaultTerm(): string
    {
        return $this->allowedTerms()[0];
    }
}
