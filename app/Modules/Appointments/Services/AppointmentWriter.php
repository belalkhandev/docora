<?php

namespace App\Modules\Appointments\Services;

use App\Modules\Appointments\Data\AppointmentInputData;
use App\Modules\Appointments\Enums\AppointmentStatus;
use App\Modules\Appointments\Enums\VisitType;
use App\Modules\Appointments\Models\Appointment;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Notifications\Jobs\NotifyNewAppointment;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final readonly class AppointmentWriter
{
    public function __construct(private SerialIssuer $serials) {}

    public function persist(Chamber $chamber, AppointmentInputData $data, AppointmentStatus $status, string $source, ?int $userId = null): Appointment
    {
        $appointment = new Appointment([
            ...$data->toModelAttributes(),
            'reference' => 'APT-'.Str::upper(Str::random(8)),
            'doctor_id' => $chamber->doctor_id,
            'user_id' => $userId,
            'status' => $status,
            'source' => $source,
            'visit_type' => $data->visit_type ?? VisitType::New,
            'follow_up_of_id' => $data->follow_up_of_id,
        ]);

        if ($status->hasSerial()) {
            $this->serials->issue($appointment, $chamber);
        }

        $appointment->save();

        NotifyNewAppointment::dispatch($appointment->id, $source === 'dashboard' ? auth()->id() : null);

        return $appointment;
    }

    public function assertNoDuplicate(int $chamberId, string $date, string $phone, VisitType $type, ?int $ignoreId = null): void
    {
        $exists = Appointment::query()
            ->where('chamber_id', $chamberId)
            ->where('date', $date)
            ->where('patient_phone', $phone)
            ->where('serial_series', $type->series())
            ->where('status', '!=', AppointmentStatus::Cancelled->value)
            ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages(['patient_phone' => __('appointments::messages.duplicate')]);
        }
    }

    public function assertNotPast(string $date): void
    {
        if ($date < CarbonImmutable::now()->toDateString()) {
            throw ValidationException::withMessages(['date' => __('appointments::messages.past_date')]);
        }
    }
}
