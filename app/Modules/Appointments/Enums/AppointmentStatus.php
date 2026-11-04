<?php

declare(strict_types=1);

namespace App\Modules\Appointments\Enums;

enum AppointmentStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function hasSerial(): bool
    {
        return $this === self::Confirmed || $this === self::Completed;
    }
}
