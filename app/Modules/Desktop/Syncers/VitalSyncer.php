<?php

namespace App\Modules\Desktop\Syncers;

use App\Modules\Assistants\Enums\AssistantPermission;
use App\Modules\Desktop\Enums\SyncType;
use App\Modules\Desktop\Support\SyncRejected;
use App\Modules\Doctors\Support\DoctorScope;
use App\Modules\Prescriptions\Data\VitalsInputData;
use App\Modules\Prescriptions\Models\DoctorPatient;
use App\Modules\Prescriptions\Models\PatientVital;
use App\Modules\Prescriptions\Services\PatientVitalService;
use App\Modules\Prescriptions\Support\VitalsRow;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\LaravelData\Support\Validation\ValidationPath;

/** Vital signs added on the patient page. They are added or removed, never edited. */
final class VitalSyncer extends BaseSyncer
{
    public function __construct(private readonly PatientSyncer $patients = new PatientSyncer) {}

    public function type(): SyncType
    {
        return SyncType::Vital;
    }

    public function visible(DoctorScope $scope): Builder
    {
        return $this->ownedIf($scope, AssistantPermission::AppointmentsView, AssistantPermission::PrescriptionsDraft);
    }

    public function export(Model $model): array
    {
        return $this->envelope($model, [
            'patient_uuid' => DoctorPatient::withTrashed()->where('doctor_id', $model->doctor_id)->where('patient_id', $model->patient_id)->value('uuid'),
            'recorded_at' => $model->created_at?->toIso8601String(),
            'vitals' => VitalsRow::typed($model),
        ]);
    }

    public function rules(array $data): array
    {
        $vitals = is_array($data['vitals'] ?? null) ? $data['vitals'] : [];
        $rules = VitalsInputData::rules(new ValidationContext($vitals, $data, ValidationPath::create('vitals')));

        return [
            'patient_uuid' => ['required', 'uuid'],
            'recorded_at' => ['nullable', 'date'],
            'vitals' => ['required', 'array'],
            ...collect($rules)->mapWithKeys(fn (array $rule, string $field): array => ["vitals.{$field}" => $rule])->all(),
        ];
    }

    public function store(DoctorScope $scope, ?Model $existing, string $uuid, array $data, CarbonImmutable $madeAt): Model
    {
        $this->requires($scope, AssistantPermission::PatientsManage);

        if ($existing !== null) {
            return $existing;
        }

        $patient = $this->patients->find($scope->doctorId, $data['patient_uuid']);

        if ($patient === null) {
            throw $this->patients->wasDeleted($scope->doctorId, $data['patient_uuid'])
                ? new SyncRejected('patient_deleted', __('desktop::messages.patient_deleted'))
                : new SyncRejected('missing', __('desktop::messages.patient_missing'));
        }

        $vitals = VitalsInputData::from(array_filter($data['vitals'], fn (mixed $value): bool => $value !== null && $value !== ''));
        $recordedAt = isset($data['recorded_at']) ? CarbonImmutable::parse($data['recorded_at'])->setTimezone(config('app.timezone')) : $madeAt;

        app(PatientVitalService::class)->record($scope, $patient->patient_id, $vitals, $uuid, $recordedAt->min(now()));

        return PatientVital::query()->where('uuid', $uuid)->firstOrFail();
    }

    public function deletable(): bool
    {
        return true;
    }

    public function delete(DoctorScope $scope, Model $existing): void
    {
        $this->requires($scope, AssistantPermission::PatientsManage);
        $existing->delete();
    }
}
