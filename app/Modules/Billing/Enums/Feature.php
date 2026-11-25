<?php

declare(strict_types=1);

namespace App\Modules\Billing\Enums;

enum Feature: string
{
    case Appointments = 'appointments';
    case Prescriptions = 'prescriptions';

    public function label(): string
    {
        return match ($this) {
            self::Appointments => 'Appointments',
            self::Prescriptions => 'Prescriptions + Appointments',
        };
    }

    public function column(): string
    {
        return $this->value.'_until';
    }

    public function monthly(): float
    {
        return (float) config("billing.{$this->value}_monthly");
    }
}
