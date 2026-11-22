<?php

declare(strict_types=1);

namespace App\Modules\Desktop\Syncers;

use App\Modules\Desktop\Enums\SyncType;
use App\Modules\Prescriptions\Models\Patient;
use Illuminate\Database\Eloquent\Model;

final class PatientSyncer extends BaseSyncer
{
    private const array FIELDS = [
        'code', 'name', 'phone', 'age', 'date_of_birth', 'gender', 'weight', 'height', 'blood_group',
        'allergies', 'conditions', 'email', 'city', 'address', 'guardian_name', 'guardian_phone', 'notes',
    ];

    public function type(): SyncType
    {
        return SyncType::Patient;
    }

    public function export(Model $model): array
    {
        return $this->envelope($model, $model->only(self::FIELDS));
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
        $patient = $existing ?? new Patient(['doctor_id' => $doctorId, 'uuid' => $uuid]);

        return $this->save($patient, $data);
    }
}
