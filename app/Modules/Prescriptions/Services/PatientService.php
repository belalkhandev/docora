<?php

namespace App\Modules\Prescriptions\Services;

use App\Modules\Appointments\Models\Appointment;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Doctors\Support\DoctorScope;
use App\Modules\Prescriptions\Data\PatientData;
use App\Modules\Prescriptions\Data\PatientFilterData;
use App\Modules\Prescriptions\Data\PatientInputData;
use App\Modules\Prescriptions\Enums\RxStatus;
use App\Modules\Prescriptions\Models\DoctorPatient;
use App\Modules\Prescriptions\Models\Patient;
use App\Modules\Prescriptions\Models\PatientVital;
use App\Modules\Prescriptions\Models\Prescription;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class PatientService
{
    public function __construct(private readonly DosageSuggestionService $dosages) {}

    public function search(DoctorScope $scope, ?string $term, int $limit = 10): array
    {
        $term = trim((string) $term);

        $ids = DB::table('doctor_patient')
            ->join('patients', 'patients.id', '=', 'doctor_patient.patient_id')
            ->where('doctor_patient.doctor_id', $scope->doctorId)
            ->whereNull('doctor_patient.deleted_at')
            ->when($term !== '', fn ($query) => $query->where(fn ($inner) => $inner
                ->where('patients.name', 'like', "%{$term}%")
                ->orWhere('patients.phone', 'like', "{$term}%")
                ->orWhere('doctor_patient.code', 'like', "{$term}%")))
            ->orderByDesc('doctor_patient.id')
            ->limit($limit)
            ->pluck('patients.id')
            ->all();

        return $this->hydrate($scope->doctorId, $ids)
            ->map(PatientData::fromModel(...))
            ->values()
            ->all();
    }

    /**
     * The patient was asked to come back in the last 30 days, or today, and nothing was written for them since.
     */
    private function followUpDue(DoctorScope $scope): QueryBuilder
    {
        $today = CarbonImmutable::now();

        return DB::table('prescriptions as due')
            ->whereColumn('due.patient_id', 'doctor_patient.patient_id')
            ->where('due.doctor_id', $scope->doctorId)
            ->when($scope->chamberIds !== null, fn ($query) => $query->whereIn('due.chamber_id', $scope->chamberIds))
            ->where('due.status', RxStatus::Finalized->value)
            ->whereNull('due.deleted_at')
            ->whereBetween('due.follow_up_date', [$today->subDays(30)->toDateString(), $today->toDateString()])
            ->whereNotExists(fn ($query) => $query
                ->from('prescriptions as later')
                ->whereColumn('later.patient_id', 'due.patient_id')
                ->whereColumn('later.doctor_id', 'due.doctor_id')
                ->whereColumn('later.id', '>', 'due.id')
                ->where('later.status', '!=', RxStatus::Voided->value)
                ->whereNull('later.deleted_at'));
    }

    public function list(DoctorScope $scope, PatientFilterData $filters): LengthAwarePaginator
    {
        $term = trim((string) $filters->search);

        $page = DB::table('doctor_patient')
            ->join('patients', 'patients.id', '=', 'doctor_patient.patient_id')
            ->leftJoin('prescriptions', fn ($join) => $join
                ->on('prescriptions.patient_id', '=', 'doctor_patient.patient_id')
                ->on('prescriptions.doctor_id', '=', 'doctor_patient.doctor_id')
                ->where('prescriptions.status', '!=', RxStatus::Voided->value)
                ->whereNull('prescriptions.deleted_at'))
            ->where('doctor_patient.doctor_id', $scope->doctorId)
            ->whereNull('doctor_patient.deleted_at')
            ->when($term !== '', fn ($query) => $query->where(fn ($inner) => $inner
                ->where('patients.name', 'like', "%{$term}%")
                ->orWhere('patients.phone', 'like', "{$term}%")
                ->orWhere('doctor_patient.code', 'like', "{$term}%")))
            ->when($filters->follow_up_due, fn ($query) => $query->whereExists($this->followUpDue($scope)))
            ->groupBy('doctor_patient.id')
            ->selectRaw('MAX(doctor_patient.patient_id) AS patient_id')
            ->selectRaw('COUNT(prescriptions.id) AS visits')
            ->selectRaw('MAX(prescriptions.date) AS last_visit')
            ->selectRaw('MAX(COALESCE(prescriptions.created_at, doctor_patient.created_at)) AS last_seen')
            ->orderByDesc('last_seen')
            ->orderByDesc('patient_id')
            ->paginate($filters->per_page, page: $filters->page);

        $patients = $this->hydrate($scope->doctorId, $page->pluck('patient_id')->all())->keyBy('id');

        return $page->through(fn (object $row): array => [
            ...PatientData::fromModel($patients[$row->patient_id])->toArray(),
            'visits' => (int) $row->visits,
            'last_visit' => $row->last_visit,
        ]);
    }

    public function find(DoctorScope $scope, int $id): Patient
    {
        return Patient::query()
            ->whereHas('links', fn (Builder $query) => $query->where('doctor_id', $scope->doctorId))
            ->with(['links' => fn ($query) => $query->where('doctor_id', $scope->doctorId)])
            ->findOrFail($id)
            ->forDoctor($scope->doctorId);
    }

    public function sameRecordIds(DoctorScope $scope, Patient $patient): array
    {
        return [$patient->id];
    }

    /**
     * The other patients this doctor added on a main patient's phone. A sub patient has none.
     *
     * @return list<array<string, mixed>>
     */
    public function family(DoctorScope $scope, Patient $patient): array
    {
        if ($patient->parent_id !== null || $patient->phone === null || $patient->phone === '') {
            return [];
        }

        return Patient::query()
            ->where('phone', $patient->phone)
            ->whereKeyNot($patient->id)
            ->whereHas('links', fn (Builder $query) => $query->where('doctor_id', $scope->doctorId))
            ->with(['links' => fn ($query) => $query->where('doctor_id', $scope->doctorId)])
            ->withCount(['prescriptions as visits' => fn (Builder $query) => $this->countable($query, $scope)])
            ->withMax(['prescriptions as last_visit' => fn (Builder $query) => $this->countable($query, $scope)], 'date')
            ->orderBy('id')
            ->get()
            ->map(fn (Patient $member): array => [
                ...PatientData::fromModel($member->forDoctor($scope->doctorId))->toArray(),
                'visits' => (int) $member->getAttribute('visits'),
                'last_visit' => $member->getAttribute('last_visit'),
            ])
            ->all();
    }

    /**
     * The main patient a sub patient belongs to, when this doctor has them too.
     *
     * @return array{id: int, name: string}|null
     */
    public function parentOf(DoctorScope $scope, Patient $patient): ?array
    {
        return Patient::query()
            ->whereKey($patient->parent_id)
            ->whereHas('links', fn (Builder $query) => $query->where('doctor_id', $scope->doctorId))
            ->first(['id', 'name'])
            ?->only(['id', 'name']);
    }

    public function create(DoctorScope $scope, PatientInputData $data): Patient
    {
        return $this->attach($scope->doctorId, $data->name, $data->shared(), $data->personal());
    }

    /**
     * Find or create the shared person for a phone and name, then link them to the doctor.
     * The first name seen on a phone is the account holder; any other name on it becomes a child.
     */
    public function attach(int $doctorId, string $name, array $shared, array $personal, ?string $uuid = null, ?string $code = null): Patient
    {
        return DB::transaction(function () use ($doctorId, $name, $shared, $personal, $uuid, $code): Patient {
            Doctor::query()->whereKey($doctorId)->lockForUpdate()->value('id');

            $patient = $this->resolve($name, $shared);
            $link = DoctorPatient::withTrashed()->where('doctor_id', $doctorId)->where('patient_id', $patient->id)->first();

            if ($link?->trashed()) {
                $blank = array_fill_keys(array_diff(DoctorPatient::PERSONAL, ['code']), null);
                $link->fill([...$blank, ...$personal, 'created_at' => now()])->restore();
            }

            if ($link === null) {
                $next = (int) DoctorPatient::withTrashed()->where('doctor_id', $doctorId)->max('id') + 1;

                DoctorPatient::query()->create([
                    ...array_filter(['uuid' => $uuid]),
                    ...$personal,
                    'doctor_id' => $doctorId,
                    'patient_id' => $patient->id,
                    'code' => $code ?? sprintf('PT-%05d', $next),
                ]);
            }

            return Patient::query()
                ->with(['links' => fn ($query) => $query->where('doctor_id', $doctorId)])
                ->findOrFail($patient->id)
                ->forDoctor($doctorId);
        });
    }

    public function resolve(string $name, array $shared): Patient
    {
        $phone = $shared['phone'] ?? null;
        $key = mb_strtolower(trim($name));

        if ($phone === null || $phone === '') {
            return Patient::query()->create(['name' => $name, ...$shared]);
        }

        $family = Patient::query()->where('phone', $phone)->lockForUpdate()->orderBy('id')->get();

        $match = $family->first(fn (Patient $member): bool => mb_strtolower(trim($member->name)) === $key);

        if ($match !== null) {
            return $match;
        }

        $root = $family->firstWhere('parent_id', null) ?? $family->first();

        return Patient::query()->create(['name' => $name, ...$shared, 'parent_id' => $root?->id]);
    }

    public function update(DoctorScope $scope, int $id, PatientInputData $data): Patient
    {
        $patient = $this->find($scope, $id);
        $link = $patient->links->firstWhere('doctor_id', $scope->doctorId);
        $sole = ! DoctorPatient::query()->where('patient_id', $patient->id)->where('doctor_id', '!=', $scope->doctorId)->exists();

        DB::transaction(function () use ($patient, $link, $sole, $data): void {
            if ($sole) {
                $shared = $data->shared();

                if ($patient->parent_id !== null || $patient->children()->exists()) {
                    unset($shared['phone']);
                } elseif ($shared['phone'] !== null && $shared['phone'] !== $patient->phone) {
                    $shared['parent_id'] = $this->mainPatientId($shared['phone']);
                }

                $patient->update(['name' => $data->name, ...$shared]);
            }

            $link->fill($data->personal());
            $link->save();
            $link->touch();
        });

        return $this->find($scope, $id);
    }

    public function delete(DoctorScope $scope, int $id): void
    {
        DB::transaction(function () use ($scope, $id): void {
            $owned = fn (Builder $query): Builder => $query->where('doctor_id', $scope->doctorId)->where('patient_id', $id);
            $link = $owned(DoctorPatient::query())->lockForUpdate()->firstOrFail();

            $owned(Prescription::query())->lockForUpdate()->get()->each->delete();
            $owned(PatientVital::query())->get()->each->delete();
            $link->delete();

            DB::afterCommit(fn () => $this->dosages->forget($scope->doctorId));
        });
    }

    public function fromAppointment(DoctorScope $scope, Appointment $appointment): Patient
    {
        $input = new PatientInputData(
            name: $appointment->patient_name,
            gender: $appointment->patient_gender,
            phone: $appointment->patient_phone,
            age: $this->ageLabel($appointment),
            weight: $appointment->patient_weight ? (string) $appointment->patient_weight : null,
            blood_group: $appointment->patient_blood_group,
            date_of_birth: $appointment->patient_dob?->toDateString(),
            height: $appointment->patient_height ? (string) $appointment->patient_height : null,
        );

        return $this->attach($scope->doctorId, $input->name, $input->shared(), $input->personal());
    }

    private function mainPatientId(string $phone): ?int
    {
        return Patient::query()->where('phone', $phone)->orderByRaw('parent_id IS NOT NULL')->orderBy('id')->value('id');
    }

    private function countable(Builder $query, DoctorScope $scope): Builder
    {
        return $query->where('doctor_id', $scope->doctorId)->where('status', '!=', RxStatus::Voided->value);
    }

    private function hydrate(int $doctorId, array $ids): Collection
    {
        if ($ids === []) {
            return new Collection;
        }

        $patients = Patient::query()
            ->whereIn('id', $ids)
            ->with(['links' => fn ($query) => $query->where('doctor_id', $doctorId)])
            ->get()
            ->each(fn (Patient $patient) => $patient->forDoctor($doctorId))
            ->keyBy('id');

        return (new Collection($ids))->map(fn (int $id): Patient => $patients[$id]);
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
