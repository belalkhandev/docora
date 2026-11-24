<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class)->in('Feature');

function sharedPatient(App\Modules\Doctors\Models\Doctor|int $doctor, array $attributes): App\Modules\Prescriptions\Models\Patient
{
    $doctorId = $doctor instanceof App\Modules\Doctors\Models\Doctor ? $doctor->id : $doctor;
    $phone = $attributes['phone'] ?? null;

    $shared = [
        'phone' => $phone === null ? null : (App\Modules\Sms\Support\SmsNumbers::normalize($phone) ?? $phone),
        'gender' => $attributes['gender'] ?? 'male',
        'age' => $attributes['age'] ?? null,
        'blood_group' => $attributes['blood_group'] ?? null,
        'date_of_birth' => $attributes['date_of_birth'] ?? null,
    ];

    $patient = app(App\Modules\Prescriptions\Services\PatientService::class)->attach(
        $doctorId,
        $attributes['name'],
        $shared,
        Illuminate\Support\Arr::only($attributes, ['weight', 'height', 'allergies', 'conditions', 'email', 'city', 'address', 'guardian_name', 'guardian_phone', 'notes']),
        $attributes['uuid'] ?? null,
        $attributes['code'] ?? null,
    );

    if (isset($attributes['created_at'])) {
        App\Modules\Prescriptions\Models\DoctorPatient::query()->where('doctor_id', $doctorId)->where('patient_id', $patient->id)
            ->update(['created_at' => $attributes['created_at'], 'updated_at' => $attributes['created_at']]);
    }

    return $patient;
}
