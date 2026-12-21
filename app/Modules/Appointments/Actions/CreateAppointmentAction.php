<?php

declare(strict_types=1);

namespace App\Modules\Appointments\Actions;

use App\Modules\Appointments\Data\AppointmentInputData;
use App\Modules\Appointments\Enums\AppointmentStatus;
use App\Modules\Appointments\Enums\VisitType;
use App\Modules\Appointments\Models\Appointment;
use App\Modules\Appointments\Queries\ScopedAppointments;
use App\Modules\Appointments\Services\AppointmentNotifier;
use App\Modules\Appointments\Services\AppointmentWriter;
use App\Modules\Appointments\Services\BookingCalendar;
use App\Modules\Assistants\Enums\AssistantPermission;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Support\DoctorScope;
use App\Modules\Sms\Enums\SmsKind;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final readonly class CreateAppointmentAction
{
    public function __construct(
        private AppointmentWriter $writer,
        private AppointmentNotifier $notifier,
        private BookingCalendar $calendar,
    ) {}

    public function handle(DoctorScope $scope, AppointmentInputData $data): Appointment
    {
        abort_unless($scope->allows($data->chamber_id), 403);
        abort_if(($data->status ?? AppointmentStatus::Pending) !== AppointmentStatus::Pending && ! $scope->can(AssistantPermission::AppointmentsStatus), 403);

        return DB::transaction(function () use ($scope, $data): Appointment {
            $chamber = Chamber::query()
                ->where('doctor_id', $scope->doctorId)
                ->lockForUpdate()
                ->findOrFail($data->chamber_id);

            if (! $chamber->is_active) {
                throw ValidationException::withMessages(['chamber_id' => __('appointments::messages.chamber_inactive')]);
            }

            $this->writer->assertNotPast($data->date);
            $this->writer->assertNoDuplicate($chamber->id, $data->date, $data->normalizedPhone(), $data->visit_type ?? VisitType::New);

            if ($data->follow_up_of_id !== null) {
                $data->follow_up_of_id = ScopedAppointments::for($scope)->findOrFail($data->follow_up_of_id, ['id'])->id;
            }

            $data->session = $this->calendar->resolveSession($chamber, $data->date, $data->session);

            $status = $data->status ?? AppointmentStatus::Pending;
            $appointment = $this->writer->persist($chamber, $data, $status, 'dashboard');
            $appointment->setRelation('chamber', $chamber);

            if ($status === AppointmentStatus::Confirmed) {
                $this->notifier->notify(SmsKind::Confirmed, $appointment);
            }

            return $appointment;
        });
    }
}
