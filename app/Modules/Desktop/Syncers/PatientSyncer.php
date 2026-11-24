<?php

declare(strict_types=1);

namespace App\Modules\Desktop\Syncers;

use App\Modules\Desktop\Enums\SyncType;
use App\Modules\Doctors\Support\DoctorScope;
use App\Modules\Prescriptions\Data\PatientInputData;
use App\Modules\Prescriptions\Models\DoctorPatient;
use App\Modules\Prescriptions\Models\Patient;
use App\Modules\Prescriptions\Services\PatientService;
use Illuminate\Database\Eloquent\Model;

final class PatientSyncer extends BaseSyncer
{
    public function type(): SyncType
    {
        return SyncType::Patient;
    }

    public function export(Model $model): array
    {
        $model->loadMissing('patient');

        return $this->envelope($model, [
            ...$model->patient->only(Patient::SHARED),
            ...$model->only(DoctorPatient::PERSONAL),
        ]);
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:20'],
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:20'],
            'age' => ['nullable', 'string', 'max:30'],
            'gender' => ['required', 'in:female,male,other'],
            'weight' => ['nullable', 'string', 'max:10'],
            'blood_group' => ['nullable', 'in:A+,A-,B+,B-,AB+,AB-,O+,O-'],
            'date_of_birth' => ['nullable', 'date_format:Y-m-d'],
            'height' => ['nullable', 'string', 'max:10'],
            'allergies' => ['nullable', 'array', 'max:30'],
            'allergies.*' => ['string', 'max:100'],
            'conditions' => ['nullable', 'array', 'max:30'],
            'conditions.*' => ['string', 'max:100'],
            'email' => ['nullable', 'email', 'max:255'],
            'city' => ['nullable', 'string', 'max:80'],
            'address' => ['nullable', 'string', 'max:255'],
            'guardian_name' => ['nullable', 'string', 'max:120'],
            'guardian_phone' => ['nullable', 'string', 'max:20'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function store(int $doctorId, ?Model $existing, string $uuid, array $data): Model
    {
        $input = new PatientInputData(
            name: $data['name'],
            gender: $data['gender'],
            phone: $data['phone'] ?? null,
            age: $data['age'] ?? null,
            weight: $data['weight'] ?? null,
            blood_group: $data['blood_group'] ?? null,
            date_of_birth: $data['date_of_birth'] ?? null,
            height: $data['height'] ?? null,
            allergies: $data['allergies'] ?? null,
            conditions: $data['conditions'] ?? null,
            email: $data['email'] ?? null,
            city: $data['city'] ?? null,
            address: $data['address'] ?? null,
            guardian_name: $data['guardian_name'] ?? null,
            guardian_phone: $data['guardian_phone'] ?? null,
            notes: $data['notes'] ?? null,
        );

        $patients = app(PatientService::class);

        if ($existing instanceof DoctorPatient) {
            $patients->update(new DoctorScope($doctorId), $existing->patient_id, $input);

            return $existing->refresh();
        }

        $patient = $patients->attach($doctorId, $input->name, $input->shared(), $input->personal(), $uuid, $data['code']);

        return DoctorPatient::query()->where('doctor_id', $doctorId)->where('patient_id', $patient->id)->firstOrFail();
    }
}
