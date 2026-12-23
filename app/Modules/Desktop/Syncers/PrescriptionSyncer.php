<?php

namespace App\Modules\Desktop\Syncers;

use App\Modules\Appointments\Models\Appointment;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Desktop\Enums\SyncType;
use App\Modules\Prescriptions\Enums\RxStatus;
use App\Modules\Prescriptions\Models\DoctorPatient;
use App\Modules\Prescriptions\Models\Prescription;
use App\Modules\Prescriptions\Support\RxDefaults;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class PrescriptionSyncer extends BaseSyncer
{
    public function type(): SyncType
    {
        return SyncType::Prescription;
    }

    public function export(Model $model): array
    {
        $model->loadMissing('appointment:id,uuid');

        return $this->envelope($model, [
            'patient_uuid' => DoctorPatient::query()->where('doctor_id', $model->doctor_id)->where('patient_id', $model->patient_id)->value('uuid'),
            'appointment_uuid' => $model->appointment?->uuid,
            'chamber_id' => $model->chamber_id,
            'amends_uuid' => $model->amends_id ? Prescription::query()->whereKey($model->amends_id)->value('uuid') : null,
            'follow_up_of_uuid' => $model->follow_up_of_id ? Prescription::query()->whereKey($model->follow_up_of_id)->value('uuid') : null,
            'number' => $model->number,
            'status' => $model->status->value,
            'revision' => $model->revision,
            'lock_version' => $model->lock_version,
            'date' => $model->date->toDateString(),
            'content' => RxDefaults::expose($model->content),
            'finalized_at' => $model->finalized_at?->toIso8601String(),
            'void_reason' => $model->void_reason,
        ]);
    }

    public function rules(): array
    {
        return [
            'patient_uuid' => ['required', 'uuid'],
            'appointment_uuid' => ['nullable', 'uuid'],
            'chamber_id' => ['nullable', 'integer'],
            'amends_uuid' => ['nullable', 'uuid'],
            'follow_up_of_uuid' => ['nullable', 'uuid'],
            'number' => ['nullable', 'string', 'max:30'],
            'status' => ['required', Rule::enum(RxStatus::class)],
            'revision' => ['required', 'integer', 'min:1'],
            'lock_version' => ['required', 'integer', 'min:1'],
            'date' => ['required', 'date_format:Y-m-d'],
            'content' => ['required', 'array'],
            'finalized_at' => ['nullable', 'date'],
            'void_reason' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function store(int $doctorId, ?Model $existing, string $uuid, array $data): Model
    {
        $patient = DoctorPatient::query()->where('doctor_id', $doctorId)->where('uuid', $data['patient_uuid'])->first()
            ?? throw ValidationException::withMessages(['patient_uuid' => 'Patient has not been synced yet.']);

        $appointment = $this->dependency(Appointment::class, $doctorId, $data['appointment_uuid'] ?? null, 'appointment_uuid');
        $amends = $this->dependency(Prescription::class, $doctorId, $data['amends_uuid'] ?? null, 'amends_uuid');
        $followUpOf = $this->dependency(Prescription::class, $doctorId, $data['follow_up_of_uuid'] ?? null, 'follow_up_of_uuid');

        $chamber = ! empty($data['chamber_id']) && Chamber::query()->where('doctor_id', $doctorId)->whereKey($data['chamber_id'])->exists()
            ? (int) $data['chamber_id']
            : null;

        if (! empty($data['number']) && Prescription::withTrashed()->where('doctor_id', $doctorId)->where('number', $data['number'])
            ->when($existing, fn ($query) => $query->whereKeyNot($existing->getKey()))->exists()) {
            throw ValidationException::withMessages(['number' => 'Prescription number is already used.']);
        }

        $prescription = $existing ?? new Prescription(['doctor_id' => $doctorId, 'uuid' => $uuid]);

        return $this->save($prescription, [
            'patient_id' => $patient->patient_id,
            'appointment_id' => $appointment?->id,
            'chamber_id' => $chamber,
            'amends_id' => $amends?->id,
            'follow_up_of_id' => $followUpOf?->id,
            'number' => $data['number'] ?? null,
            'status' => $data['status'],
            'revision' => $data['revision'],
            'lock_version' => $data['lock_version'],
            'date' => $data['date'],
            'content' => $data['content'],
            'finalized_at' => $data['finalized_at'] ?? null,
            'void_reason' => $data['void_reason'] ?? null,
        ]);
    }

    private function dependency(string $model, int $doctorId, ?string $uuid, string $field): ?Model
    {
        if ($uuid === null) {
            return null;
        }

        return $model::withoutGlobalScope(SoftDeletingScope::class)->where('doctor_id', $doctorId)->where('uuid', $uuid)->first()
            ?? throw ValidationException::withMessages([$field => 'Related record has not been synced yet.']);
    }
}
