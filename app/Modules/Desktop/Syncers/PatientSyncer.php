<?php

namespace App\Modules\Desktop\Syncers;

use App\Modules\Assistants\Enums\AssistantPermission;
use App\Modules\Desktop\Enums\SyncType;
use App\Modules\Doctors\Support\DoctorScope;
use App\Modules\Prescriptions\Data\PatientInputData;
use App\Modules\Prescriptions\Models\DoctorPatient;
use App\Modules\Prescriptions\Models\Patient;
use App\Modules\Prescriptions\Services\PatientService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class PatientSyncer extends BaseSyncer
{
    public function type(): SyncType
    {
        return SyncType::Patient;
    }

    public function onlineId(Model $model): int
    {
        return (int) $model->getAttribute('patient_id');
    }

    public function visible(DoctorScope $scope): Builder
    {
        return $this->ownedIf($scope, AssistantPermission::AppointmentsView, AssistantPermission::PrescriptionsDraft);
    }

    public function export(Model $model): array
    {
        $model->loadMissing('patient');

        return $this->envelope($model, [
            ...$model->patient->only(Patient::SHARED),
            ...$model->only(DoctorPatient::PERSONAL),
        ]);
    }

    public function rules(array $data): array
    {
        return ['code' => ['required', 'string', 'max:20'], ...PatientInputData::rules()];
    }

    public function store(DoctorScope $scope, ?Model $existing, string $uuid, array $data, CarbonImmutable $madeAt): Model
    {
        $this->requires($scope, AssistantPermission::PatientsManage);

        $input = PatientInputData::from($data);
        $patients = app(PatientService::class);

        if ($existing instanceof DoctorPatient) {
            $patients->update($scope, $existing->patient_id, $input);

            return $existing->refresh();
        }

        $codeTaken = DoctorPatient::withTrashed()->where('doctor_id', $scope->doctorId)->where('code', $data['code'])->exists();
        $patient = $patients->attach($scope->doctorId, $input->name, $input->shared(), $input->personal(), $uuid, $codeTaken ? null : $data['code']);
        $link = DoctorPatient::query()->where('doctor_id', $scope->doctorId)->where('patient_id', $patient->id)->firstOrFail();

        return $link->uuid === $uuid ? $link : $this->addMissing($link, $input->personal());
    }

    /**
     * The same phone and name was already on the server. What was typed offline only fills gaps, and allergies and
     * conditions are added together, so a warning is never lost.
     *
     * @param  array<string, mixed>  $typed
     */
    private function addMissing(DoctorPatient $link, array $typed): DoctorPatient
    {
        foreach ($typed as $field => $value) {
            if (in_array($field, ['allergies', 'conditions'], true)) {
                $both = array_values(array_unique([...($link->getAttribute($field) ?? []), ...($value ?? [])]));
                $link->setAttribute($field, $both === [] ? null : $both);
            } elseif (blank($link->getAttribute($field)) && filled($value)) {
                $link->setAttribute($field, $value);
            }
        }

        $link->save();

        return $link->refresh();
    }
}
