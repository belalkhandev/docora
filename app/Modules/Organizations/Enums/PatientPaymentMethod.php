<?php

namespace App\Modules\Organizations\Enums;

/** How a patient paid the organization. Docora only records it; the money never passes through Docora. */
enum PatientPaymentMethod: string
{
    case Cash = 'cash';
    case Bkash = 'bkash';
    case Nagad = 'nagad';
    case Card = 'card';

    public function label(): string
    {
        return $this === self::Bkash ? 'bKash' : ucfirst($this->value);
    }
}
