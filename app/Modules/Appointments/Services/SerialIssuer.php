<?php

declare(strict_types=1);

namespace App\Modules\Appointments\Services;

use App\Modules\Appointments\Models\Appointment;
use App\Modules\Chambers\Models\Chamber;

final readonly class SerialIssuer
{
    public function __construct(private BookingCalendar $calendar) {}

    public function issue(Appointment $appointment, Chamber $chamber): void
    {
        $date = $appointment->date->toDateString();

        $serial = (int) Appointment::query()
            ->where('chamber_id', $chamber->id)
            ->where('date', $date)
            ->max('serial') + 1;

        $appointment->serial = $serial;
        $appointment->expected_time = $this->calendar->expectedTime($chamber, $date, $serial);
    }

    public function clear(Appointment $appointment): void
    {
        $appointment->serial = null;
        $appointment->expected_time = null;
    }
}
