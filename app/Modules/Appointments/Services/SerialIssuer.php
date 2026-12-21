<?php

declare(strict_types=1);

namespace App\Modules\Appointments\Services;

use App\Modules\Appointments\Enums\VisitType;
use App\Modules\Appointments\Models\Appointment;
use App\Modules\Chambers\Models\Chamber;

final readonly class SerialIssuer
{
    public function __construct(private BookingCalendar $calendar) {}

    public function issue(Appointment $appointment, Chamber $chamber): void
    {
        $date = $appointment->date->toDateString();
        $session = (int) ($appointment->session ?? 0);

        $serial = (int) Appointment::query()
            ->where('chamber_id', $chamber->id)
            ->where('date', $date)
            ->where('serial_series', $appointment->visit_type->series())
            ->max('serial') + 1;

        $appointment->serial = $serial;
        $appointment->called_at = null;
        $appointment->reminded_at = null;
        $appointment->expected_time = $appointment->visit_type === VisitType::New
            ? $this->calendar->expectedTime($chamber, $date, $this->seated($chamber->id, $date, $session, $appointment->id) + 1, $session)
            : null;
    }

    public function clear(Appointment $appointment): void
    {
        $appointment->serial = null;
        $appointment->called_at = null;
        $appointment->reminded_at = null;
        $appointment->expected_time = null;
    }

    /** Regular visits only, because follow-ups and reports are seen in between and take no slot. */
    public function seated(int $chamberId, string $date, int $session, ?int $ignoreId = null): int
    {
        return Appointment::query()
            ->where('chamber_id', $chamberId)
            ->where('date', $date)
            ->where('serial_series', VisitType::New->series())
            ->whereNotNull('serial')
            ->whereRaw('COALESCE(`session`, 0) = ?', [$session])
            ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
            ->count();
    }
}
