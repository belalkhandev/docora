<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Services;

use App\Modules\Appointments\Models\Appointment;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Doctors\Support\DoctorScope;
use App\Modules\Prescriptions\Data\PatientData;
use App\Modules\Prescriptions\Data\PatientFilterData;
use App\Modules\Prescriptions\Data\PatientInputData;
use App\Modules\Prescriptions\Enums\RxStatus;
use App\Modules\Prescriptions\Models\Patient;
use Illuminate\Database\Query\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

final class PatientService
{
    public function search(DoctorScope $scope, ?string $term, int $limit = 10): array
    {
        $term = trim((string) $term);

        return Patient::query()
            ->where('doctor_id', $scope->doctorId)
            ->when($term !== '', fn ($query) => $query->where(fn ($inner) => $inner
                ->where('name', 'like', "%{$term}%")
                ->orWhere('phone', 'like', "{$term}%")
                ->orWhere('code', 'like', "{$term}%")))
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->map(PatientData::fromModel(...))
            ->all();
    }

    /**
     * One row per person (same name and phone), most recently seen first.
     */
    public function list(DoctorScope $scope, PatientFilterData $filters): LengthAwarePaginator
    {
        $term = trim((string) $filters->search);

        $people = DB::table('patients')
            ->leftJoin('prescriptions', fn ($join) => $join
                ->on('prescriptions.patient_id', '=', 'patients.id')
                ->where('prescriptions.status', '!=', RxStatus::Voided->value))
            ->where('patients.doctor_id', $scope->doctorId)
            ->when($term !== '', fn (Builder $query) => $query->where(fn (Builder $inner) => $inner
                ->where('patients.name', 'like', "%{$term}%")
                ->orWhere('patients.phone', 'like', "{$term}%")
                ->orWhere('patients.code', 'like', "{$term}%")))
            ->groupByRaw("LOWER(TRIM(patients.name)), COALESCE(patients.phone, '')")
            ->selectRaw('MAX(patients.id) AS latest_id')
            ->selectRaw('COUNT(prescriptions.id) AS visits')
            ->selectRaw('MAX(prescriptions.date) AS last_visit')
            ->selectRaw('MAX(COALESCE(prescriptions.created_at, patients.created_at)) AS last_seen');

        return Patient::query()
            ->joinSub($people, 'people', 'people.latest_id', '=', 'patients.id')
            ->orderByDesc('people.last_seen')
            ->orderByDesc('patients.id')
            ->select(['patients.*', 'people.visits', 'people.last_visit'])
            ->paginate($filters->per_page, page: $filters->page)
            ->through(fn (Patient $patient): array => [
                ...PatientData::fromModel($patient)->toArray(),
                'visits' => (int) $patient->getAttribute('visits'),
                'last_visit' => $patient->getAttribute('last_visit'),
            ]);
    }

    public function find(DoctorScope $scope, int $id): Patient
    {
        return Patient::query()->where('doctor_id', $scope->doctorId)->findOrFail($id);
    }

    public function sameRecordIds(DoctorScope $scope, Patient $patient): array
    {
        return Patient::query()
            ->where('doctor_id', $scope->doctorId)
            ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower(trim($patient->name))])
            ->where(fn ($query) => $patient->phone === null
                ? $query->whereNull('phone')
                : $query->where('phone', $patient->phone))
            ->pluck('id')
            ->all();
    }

    public function create(DoctorScope $scope, PatientInputData $data): Patient
    {
        return DB::transaction(function () use ($scope, $data): Patient {
            Doctor::query()->whereKey($scope->doctorId)->lockForUpdate()->value('id');

            $next = (int) Patient::query()->where('doctor_id', $scope->doctorId)->max('id') + 1;

            return Patient::query()->create([
                'doctor_id' => $scope->doctorId,
                'code' => sprintf('PT-%05d', $next),
                'name' => $data->name,
                ...$data->columns(),
            ]);
        });
    }

    public function update(DoctorScope $scope, int $id, PatientInputData $data): Patient
    {
        $patient = Patient::query()->where('doctor_id', $scope->doctorId)->findOrFail($id);

        $patient->update(['name' => $data->name, ...$data->columns()]);

        return $patient;
    }

    public function fromAppointment(DoctorScope $scope, Appointment $appointment): Patient
    {
        $existing = Patient::query()
            ->where('doctor_id', $scope->doctorId)
            ->where('phone', $appointment->patient_phone)
            ->where('name', $appointment->patient_name)
            ->first();

        return $existing ?? $this->create($scope, new PatientInputData(
            name: $appointment->patient_name,
            gender: $appointment->patient_gender,
            phone: $appointment->patient_phone,
            age: $this->ageLabel($appointment),
            weight: $appointment->patient_weight ? (string) $appointment->patient_weight : null,
            blood_group: $appointment->patient_blood_group,
            date_of_birth: $appointment->patient_dob?->toDateString(),
            height: $appointment->patient_height ? (string) $appointment->patient_height : null,
        ));
    }

    private function ageLabel(Appointment $appointment): string
    {
        $parts = array_filter([
            $appointment->patient_age ? "{$appointment->patient_age}y" : null,
            $appointment->patient_age_months ? "{$appointment->patient_age_months}m" : null,
            $appointment->patient_age_days ? "{$appointment->patient_age_days}d" : null,
        ]);

        return $parts === [] ? '0y' : implode(' ', $parts);
    }
}
