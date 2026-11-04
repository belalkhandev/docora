<?php

declare(strict_types=1);

namespace App\Modules\Appointments\Actions;

use App\Modules\Appointments\Data\AppointmentInputData;
use App\Modules\Appointments\Enums\AppointmentStatus;
use App\Modules\Appointments\Models\Appointment;
use App\Modules\Appointments\Queries\ScopedAppointments;
use App\Modules\Appointments\Services\AppointmentNotifier;
use App\Modules\Appointments\Services\AppointmentWriter;
use App\Modules\Appointments\Services\SerialIssuer;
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
    ) {}

    public function handle(DoctorScope $scope, int $id, AppointmentInputData $data): Appointment
    {
        abort_unless($scope->allows($data->chamber_id), 403);

        return DB::transaction(function () use ($scope, $id, $data): Appointment {
            $appointment = ScopedAppointments::for($scope)->lockForUpdate()->findOrFail($id);
            $chamber = Chamber::query()->where('doctor_id', $scope->doctorId)->lockForUpdate()->findOrFail($data->chamber_id);

            $moved = $chamber->id !== $appointment->chamber_id || $data->date !== $appointment->date->toDateString();

            if ($moved) {
                $this->writer->assertNotPast($data->date);
                $this->writer->assertNoDuplicate($chamber->id, $data->date, $data->normalizedPhone(), $appointment->id);
            }

            $before = $appointment->status;
            $status = $data->status ?? $before;

            $appointment->fill([...$data->toModelAttributes(), 'status' => $status]);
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

            return;
        }

        if (! $before->hasSerial()) {
            $this->serials->issue($appointment, $chamber);
            $this->notifier->notify(SmsKind::Confirmed, $appointment);
        } elseif ($moved) {
            $this->serials->issue($appointment, $chamber);
            $this->notifier->notify(SmsKind::Rescheduled, $appointment);
        }
    }
}
