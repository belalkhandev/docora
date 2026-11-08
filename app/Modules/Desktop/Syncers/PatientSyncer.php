<?php

declare(strict_types=1);

namespace App\Modules\Desktop\Syncers;

use App\Modules\Desktop\Enums\SyncType;
use App\Modules\Prescriptions\Models\Patient;
use Illuminate\Database\Eloquent\Model;

final class PatientSyncer extends BaseSyncer
{
    public function type(): SyncType
    {
        return SyncType::Patient;
    }

    public function export(Model $model): array
    {
        return $this->envelope($model, $model->only(['code', 'name', 'phone', 'age', 'gender', 'weight', 'blood_group']));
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
        ];
    }

    public function store(int $doctorId, ?Model $existing, string $uuid, array $data): Model
    {
        $patient = $existing ?? new Patient(['doctor_id' => $doctorId, 'uuid' => $uuid]);

        return $this->save($patient, $data);
    }
}
