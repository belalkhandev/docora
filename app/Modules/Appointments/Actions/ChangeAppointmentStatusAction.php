<?php

namespace App\Modules\Appointments\Actions;

use App\Modules\Appointments\Enums\AppointmentStatus;
use App\Modules\Appointments\Models\Appointment;
use App\Modules\Appointments\Queries\ScopedAppointments;
use App\Modules\Appointments\Services\AppointmentNotifier;
use App\Modules\Appointments\Services\AppointmentWriter;
use App\Modules\Appointments\Services\SerialIssuer;
use App\Modules\Assistants\Enums\AssistantPermission;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Support\DoctorScope;
use App\Modules\Sms\Enums\SmsKind;
use Illuminate\Support\Facades\DB;

final readonly class ChangeAppointmentStatusAction
{
    public function __construct(
        private SerialIssuer $serials,
        private AppointmentNotifier $notifier,
        private AppointmentWriter $writer,
    ) {}

    public function handle(DoctorScope $scope, int $id, AppointmentStatus $status): Appointment
    {
        abort_unless($scope->can($status === AppointmentStatus::Cancelled ? AssistantPermission::AppointmentsBook : AssistantPermission::AppointmentsStatus), 403);

        return DB::transaction(function () use ($scope, $id, $status): Appointment {
            $appointment = ScopedAppointments::for($scope)->lockForUpdate()->findOrFail($id);

            return $this->transition($appointment, $status);
        });
    }

    /** Without $tell no SMS goes out, for a change the patient made and sees in the app. */
    public function transition(Appointment $appointment, AppointmentStatus $status, bool $tell = true): Appointment
    {
        if ($appointment->status === $status) {
            return $appointment;
        }

        if ($appointment->status === AppointmentStatus::Cancelled) {
            $this->assertStillFree($appointment);
        }

        $appointment->status = $status;

        if ($status === AppointmentStatus::Cancelled) {
            $appointment->called_at = null;
        }

        match ($status) {
            AppointmentStatus::Confirmed => $this->confirm($appointment),
            AppointmentStatus::Pending => $this->serials->clear($appointment),
            AppointmentStatus::Cancelled => $tell ? $this->notifier->notify(SmsKind::Cancelled, $appointment) : null,
            AppointmentStatus::Completed => null,
        };

        $appointment->save();

        return $appointment;
    }

    /** The patient may have booked again since this one was cancelled. The chamber is locked, so nobody books meanwhile. */
    private function assertStillFree(Appointment $appointment): void
    {
        Chamber::query()->lockForUpdate()->findOrFail($appointment->chamber_id);

        $this->writer->assertNoDuplicate($appointment->chamber_id, $appointment->date->toDateString(), $appointment->patient_phone, $appointment->visit_type, $appointment->id);
    }

    private function confirm(Appointment $appointment): void
    {
        if ($appointment->serial === null) {
            $chamber = Chamber::query()->lockForUpdate()->findOrFail($appointment->chamber_id);
            $this->serials->issue($appointment, $chamber);
        }

        $this->notifier->notify(SmsKind::Confirmed, $appointment);
    }
}
