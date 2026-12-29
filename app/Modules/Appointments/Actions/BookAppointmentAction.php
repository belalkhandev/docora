<?php

namespace App\Modules\Appointments\Actions;

use App\Modules\Appointments\Data\AppointmentInputData;
use App\Modules\Appointments\Enums\AppointmentStatus;
use App\Modules\Appointments\Enums\VisitType;
use App\Modules\Appointments\Models\Appointment;
use App\Modules\Appointments\Services\AppointmentNotifier;
use App\Modules\Appointments\Services\AppointmentWriter;
use App\Modules\Appointments\Services\BookingCalendar;
use App\Modules\Appointments\Services\SerialIssuer;
use App\Modules\Auth\Models\User;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Enums\DoctorStatus;
use App\Modules\Sms\Enums\SmsKind;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final readonly class BookAppointmentAction
{
    public function __construct(
        private BookingCalendar $calendar,
        private AppointmentWriter $writer,
        private AppointmentNotifier $notifier,
        private SerialIssuer $serials,
    ) {}

    public function handle(AppointmentInputData $data, ?User $user, string $source): Appointment
    {
        return DB::transaction(function () use ($data, $user, $source): Appointment {
            $chamber = Chamber::query()
                ->with('doctor:id,title,first_name,last_name,status,is_listed,accepts_appointments')
                ->lockForUpdate()
                ->find($data->chamber_id);

            abort_if($chamber === null || $chamber->doctor->status !== DoctorStatus::Published || ! $chamber->doctor->is_listed, 404);

            if (! $chamber->doctor->accepts_appointments || ! $chamber->is_active || $chamber->fee === null) {
                throw ValidationException::withMessages(['chamber_id' => __('appointments::messages.not_accepting')]);
            }

            if (! in_array($data->date, $this->calendar->bookableDates($chamber), true)) {
                throw ValidationException::withMessages(['date' => __('appointments::messages.date_unavailable')]);
            }

            $data->visit_type = VisitType::New;
            $data->follow_up_of_id = null;
            $this->writer->assertNoDuplicate($chamber->id, $data->date, $data->normalizedPhone(), $data->visit_type);
            $this->assertCapacity($chamber, $data->date);

            $data->session = $this->calendar->resolveSession($chamber, $data->date, $data->session);
            $sessions = $this->calendar->sessions($chamber, $data->date);

            if ($this->calendar->sessionIsOver($sessions[$data->session], $data->date)) {
                throw ValidationException::withMessages(['session' => __('appointments::messages.session_unavailable')]);
            }

            $status = $this->autoConfirms($chamber, $data->date, $data->session, (int) $sessions[$data->session]['limit'])
                ? AppointmentStatus::Confirmed
                : AppointmentStatus::Pending;
            $appointment = $this->writer->persist($chamber, $data, $status, $source, $user?->id);
            $appointment->setRelation('chamber', $chamber)->setRelation('doctor', $chamber->doctor);

            $this->notifier->notify($status === AppointmentStatus::Confirmed ? SmsKind::Confirmed : SmsKind::Received, $appointment);

            return $appointment;
        });
    }

    private function autoConfirms(Chamber $chamber, string $date, int $session, int $limit): bool
    {
        if (! $chamber->auto_confirm) {
            return false;
        }

        return $limit <= 0 || $this->serials->seated($chamber->id, $date, $session) < $limit;
    }

    private function assertCapacity(Chamber $chamber, string $date): void
    {
        if ($chamber->daily_limit <= 0) {
            return;
        }

        $taken = Appointment::query()
            ->where('chamber_id', $chamber->id)
            ->where('date', $date)
            ->where('serial_series', VisitType::New->series())
            ->where('status', '!=', AppointmentStatus::Cancelled->value)
            ->count();

        if ($taken >= $chamber->daily_limit) {
            throw ValidationException::withMessages(['date' => __('appointments::messages.full')]);
        }
    }
}
