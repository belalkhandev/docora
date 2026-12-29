<?php

namespace App\Modules\Appointments\Actions;

use App\Modules\Appointments\Data\AppointmentInputData;
use App\Modules\Appointments\Enums\AppointmentStatus;
use App\Modules\Appointments\Models\Appointment;
use App\Modules\Appointments\Queries\ScopedAppointments;
use App\Modules\Appointments\Services\AppointmentNotifier;
use App\Modules\Appointments\Services\AppointmentWriter;
use App\Modules\Appointments\Services\BookingCalendar;
use App\Modules\Appointments\Services\SerialIssuer;
use App\Modules\Assistants\Enums\AssistantPermission;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Support\DoctorScope;
use App\Modules\Sms\Enums\SmsKind;
use Illuminate\Support\Facades\DB;

final readonly class UpdateAppointmentAction
{
    public function __construct(
        private AppointmentWriter $writer,
        private SerialIssuer $serials,
        private AppointmentNotifier $notifier,
        private BookingCalendar $calendar,
    ) {}

    public function handle(DoctorScope $scope, int $id, AppointmentInputData $data): Appointment
    {
        abort_unless($scope->allows($data->chamber_id), 403);

        return DB::transaction(function () use ($scope, $id, $data): Appointment {
            $appointment = ScopedAppointments::for($scope)->lockForUpdate()->findOrFail($id);
            $chamber = Chamber::query()->where('doctor_id', $scope->doctorId)->lockForUpdate()->findOrFail($data->chamber_id);

            $moved = $chamber->id !== $appointment->chamber_id || $data->date !== $appointment->date->toDateString();
            $type = $data->visit_type ?? $appointment->visit_type;
            $otherSeries = $type->series() !== $appointment->visit_type->series();

            if ($moved) {
                $this->writer->assertNotPast($data->date);
            }

            $before = $appointment->status;
            $status = $data->status ?? $before;
            $reopened = $before === AppointmentStatus::Cancelled;
            $otherPhone = $data->normalizedPhone() !== $appointment->patient_phone;

            if ($status !== AppointmentStatus::Cancelled && ($moved || $otherSeries || $otherPhone || $reopened)) {
                $this->writer->assertNoDuplicate($chamber->id, $data->date, $data->normalizedPhone(), $type, $appointment->id);
            }

            $current = (int) ($appointment->session ?? 0);
            $data->session = $data->session === null && ! $moved
                ? $current
                : $this->calendar->resolveSession($chamber, $data->date, $data->session);
            $moved = $moved || $otherSeries || $data->session !== $current;

            abort_if($status !== $before && $status !== AppointmentStatus::Cancelled && ! $scope->can(AssistantPermission::AppointmentsStatus), 403);

            $appointment->fill([...$data->toModelAttributes(), 'status' => $status, 'visit_type' => $type]);
            $appointment->setRelation('chamber', $chamber);

            $this->reconcile($appointment, $chamber, $before, $status, $moved);
            $appointment->save();

            return $appointment;
        });
    }

    private function reconcile(Appointment $appointment, Chamber $chamber, AppointmentStatus $before, AppointmentStatus $status, bool $moved): void
    {
        if ($status === AppointmentStatus::Pending) {
            $this->serials->clear($appointment);

            return;
        }

        if ($status === AppointmentStatus::Cancelled) {
            if ($before !== AppointmentStatus::Cancelled) {
                $this->notifier->notify(SmsKind::Cancelled, $appointment);
            }

            $appointment->called_at = null;

            // Its serial belongs to the old day, so it must not come back when the visit is reopened.
            if ($moved) {
                $this->serials->clear($appointment);
            }

            return;
        }

        if (! $before->hasSerial()) {
            // A reopened visit keeps its serial, as with the status button. Serials are never given twice.
            if ($moved || $appointment->serial === null) {
                $this->serials->issue($appointment, $chamber);
            }

            $this->notifier->notify(SmsKind::Confirmed, $appointment);
        } elseif ($moved) {
            $this->serials->issue($appointment, $chamber);
            $this->notifier->notify(SmsKind::Rescheduled, $appointment);
        }
    }
}
