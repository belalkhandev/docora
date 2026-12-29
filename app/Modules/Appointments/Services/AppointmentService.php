<?php

namespace App\Modules\Appointments\Services;

use App\Modules\Appointments\Actions\BookAppointmentAction;
use App\Modules\Appointments\Actions\ChangeAppointmentStatusAction;
use App\Modules\Appointments\Actions\CreateAppointmentAction;
use App\Modules\Appointments\Actions\UpdateAppointmentAction;
use App\Modules\Appointments\Data\AppointmentData;
use App\Modules\Appointments\Data\AppointmentFilterData;
use App\Modules\Appointments\Data\AppointmentInputData;
use App\Modules\Appointments\Data\AppointmentStatsData;
use App\Modules\Appointments\Data\AvailabilityData;
use App\Modules\Appointments\Enums\AppointmentStatus;
use App\Modules\Appointments\Enums\VisitType;
use App\Modules\Appointments\Models\Appointment;
use App\Modules\Appointments\Queries\AppointmentListQuery;
use App\Modules\Appointments\Queries\ScopedAppointments;
use App\Modules\Assistants\Enums\AssistantPermission;
use App\Modules\Auth\Models\User;
use App\Modules\Auth\Support\PhoneNumber;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Support\DoctorScope;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final readonly class AppointmentService
{
    public function __construct(
        private BookingCalendar $calendar,
        private BookAppointmentAction $book,
        private CreateAppointmentAction $create,
        private UpdateAppointmentAction $update,
        private ChangeAppointmentStatusAction $status,
        private AppointmentListQuery $list,
    ) {}

    public function availability(int $chamberId): array
    {
        $chamber = Chamber::query()
            ->select(['id', 'doctor_id', 'fee', 'daily_limit', 'advance_days', 'schedule'])
            ->where('is_active', true)
            ->whereHas('doctor', fn ($query) => $query->published()->where('accepts_appointments', true))
            ->findOrFail($chamberId);

        $dates = $chamber->fee === null ? [] : $this->calendar->bookableDates($chamber);

        if ($dates === []) {
            return [];
        }

        $taken = Appointment::query()
            ->where('chamber_id', $chamber->id)
            ->whereIn('date', $dates)
            ->where('serial_series', VisitType::New->series())
            ->where('status', '!=', AppointmentStatus::Cancelled->value)
            ->groupBy('date')
            ->selectRaw('date, COUNT(*) AS total')
            ->pluck('total', 'date');

        return array_map(function (string $date) use ($taken, $chamber): AvailabilityData {
            $count = (int) ($taken[$date] ?? 0);

            $sessions = [];

            foreach ($this->calendar->sessions($chamber, $date) as $index => $session) {
                if (! $this->calendar->sessionIsOver($session, $date)) {
                    $sessions[] = ['index' => $index, 'opens_at' => $session['opens_at'], 'closes_at' => $session['closes_at']];
                }
            }

            return new AvailabilityData($date, $count, $chamber->daily_limit, $chamber->daily_limit > 0 && $count >= $chamber->daily_limit, $sessions);
        }, $dates);
    }

    public function book(AppointmentInputData $data, ?User $user, string $source): AppointmentData
    {
        return AppointmentData::fromModel($this->book->handle($data, $user, $source));
    }

    public function create(DoctorScope $scope, AppointmentInputData $data): AppointmentData
    {
        return AppointmentData::fromModel($this->create->handle($scope, $data)->loadMissing('chamber:id,name'));
    }

    public function update(DoctorScope $scope, int $id, AppointmentInputData $data): AppointmentData
    {
        return AppointmentData::fromModel($this->update->handle($scope, $id, $data));
    }

    public function changeStatus(DoctorScope $scope, int $id, AppointmentStatus $status): AppointmentData
    {
        return AppointmentData::fromModel($this->status->handle($scope, $id, $status)->loadMissing('chamber:id,name'));
    }

    public function find(DoctorScope $scope, int $id): AppointmentData
    {
        return AppointmentData::fromModel(ScopedAppointments::for($scope)->with('chamber:id,name')->findOrFail($id));
    }

    public function paginate(DoctorScope $scope, AppointmentFilterData $filters): LengthAwarePaginator
    {
        return $this->list->paginate($scope, $filters)->through(AppointmentData::fromModel(...));
    }

    public function forPatientRecord(DoctorScope $scope, ?string $phone, string $name): array
    {
        if ($phone === null || trim($phone) === '' || ! $scope->can(AssistantPermission::AppointmentsView)) {
            return [];
        }

        return ScopedAppointments::for($scope)
            ->with('chamber:id,name')
            ->whereIn('patient_phone', PhoneNumber::variants($phone))
            ->whereRaw('LOWER(TRIM(patient_name)) = ?', [mb_strtolower(trim($name))])
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->limit(100)
            ->get()
            ->map(AppointmentData::fromModel(...))
            ->all();
    }

    /** @param  list<int>  $chamberIds */
    public function paginateInChambers(array $chamberIds, AppointmentFilterData $filters): LengthAwarePaginator
    {
        $query = ScopedAppointments::inChambers($chamberIds)->with(['chamber:id,name', 'doctor:id,title,first_name,last_name']);

        return $this->list->paginateFrom($query, $filters)->through(AppointmentData::fromModel(...));
    }

    /** @param  list<int>  $chamberIds */
    public function statsInChambers(array $chamberIds): AppointmentStatsData
    {
        return $this->list->statsFrom(ScopedAppointments::inChambers($chamberIds));
    }

    public function stats(DoctorScope $scope): AppointmentStatsData
    {
        return $this->list->stats($scope);
    }

    /**
     * The newest appointments booked with a phone, for everyone on it or only for one name, plus the given ones.
     *
     * @param  list<int>  $ids
     * @return list<AppointmentData>
     */
    public function forPhone(DoctorScope $scope, ?string $phone, ?string $name, array $ids): array
    {
        return ScopedAppointments::for($scope)
            ->where(fn (Builder $query) => $query
                ->whereIn('id', $ids)
                ->when($phone, fn (Builder $either, string $phone) => $either->orWhere(fn (Builder $booked) => $booked
                    ->where('patient_phone', $phone)
                    ->when($name, fn (Builder $one, string $name) => $one->whereRaw('LOWER(TRIM(patient_name)) = ?', [mb_strtolower(trim($name))])))))
            ->with('chamber:id,name')
            ->orderByDesc('date')->orderByDesc('id')
            ->limit(100)
            ->get()
            ->map(AppointmentData::fromModel(...))
            ->all();
    }

    public function forPatient(User $user, int $page = 1, int $perPage = 20): LengthAwarePaginator
    {
        return Appointment::query()
            ->where('user_id', $user->id)
            ->with(['chamber:id,name', 'doctor:id,title,first_name,last_name'])
            ->orderByDesc('date')->orderByDesc('id')
            ->paginate($perPage, page: $page)
            ->through(AppointmentData::fromModel(...));
    }

    public function cancelForPatient(User $user, string $reference): AppointmentData
    {
        return DB::transaction(function () use ($user, $reference): AppointmentData {
            $appointment = Appointment::query()
                ->where('user_id', $user->id)
                ->where('reference', $reference)
                ->with(['chamber:id,name', 'doctor:id,title,first_name,last_name'])
                ->lockForUpdate()
                ->firstOrFail();

            $cancellable = in_array($appointment->status, [AppointmentStatus::Pending, AppointmentStatus::Confirmed], true)
                && $appointment->date->toDateString() >= CarbonImmutable::now()->toDateString();

            if (! $cancellable) {
                throw ValidationException::withMessages(['reference' => __('appointments::messages.not_cancellable')]);
            }

            return AppointmentData::fromModel($this->status->transition($appointment, AppointmentStatus::Cancelled));
        });
    }
}
