<?php

declare(strict_types=1);

namespace App\Modules\Appointments\Actions;

use App\Modules\Appointments\Data\AppointmentInputData;
use App\Modules\Appointments\Enums\AppointmentStatus;
use App\Modules\Appointments\Models\Appointment;
use App\Modules\Appointments\Services\AppointmentNotifier;
use App\Modules\Appointments\Services\AppointmentWriter;
use App\Modules\Appointments\Services\BookingCalendar;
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
    ) {}

    public function handle(AppointmentInputData $data, ?User $user, string $source): Appointment
    {
        return DB::transaction(function () use ($data, $user, $source): Appointment {
            $chamber = Chamber::query()
                ->with('doctor:id,title,first_name,last_name,status,accepts_appointments')
                ->lockForUpdate()
                ->find($data->chamber_id);

            abort_if($chamber === null || $chamber->doctor->status !== DoctorStatus::Published, 404);

            if (! $chamber->doctor->accepts_appointments || ! $chamber->is_active) {
                throw ValidationException::withMessages(['chamber_id' => __('appointments::messages.not_accepting')]);
            }

            if (! in_array($data->date, $this->calendar->bookableDates($chamber), true)) {
                throw ValidationException::withMessages(['date' => __('appointments::messages.date_unavailable')]);
            }

            $this->writer->assertNoDuplicate($chamber->id, $data->date, $data->normalizedPhone());
            $this->assertCapacity($chamber, $data->date);

            $status = $chamber->auto_confirm ? AppointmentStatus::Confirmed : AppointmentStatus::Pending;
            $appointment = $this->writer->persist($chamber, $data, $status, $source, $user?->id);
            $appointment->setRelation('chamber', $chamber)->setRelation('doctor', $chamber->doctor);

            $this->notifier->notify($status === AppointmentStatus::Confirmed ? SmsKind::Confirmed : SmsKind::Received, $appointment);

            return $appointment;
        });
    }

    private function assertCapacity(Chamber $chamber, string $date): void
    {
        if ($chamber->daily_limit <= 0) {
            return;
        }

        $taken = Appointment::query()
            ->where('chamber_id', $chamber->id)
            ->where('date', $date)
            ->where('status', '!=', AppointmentStatus::Cancelled->value)
            ->count();

        if ($taken >= $chamber->daily_limit) {
            throw ValidationException::withMessages(['date' => __('appointments::messages.full')]);
        }
    }
}
