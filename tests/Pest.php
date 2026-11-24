<?php

declare(strict_types=1);

use App\Modules\Doctors\Models\Doctor;
use App\Modules\Prescriptions\Models\DoctorPatient;
use App\Modules\Prescriptions\Models\Patient;
use App\Modules\Prescriptions\Services\PatientService;
use App\Modules\Sms\Support\SmsNumbers;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class)->in('Feature');

function sharedPatient(Doctor|int $doctor, array $attributes): Patient
{
    $doctorId = $doctor instanceof Doctor ? $doctor->id : $doctor;
    $phone = $attributes['phone'] ?? null;

    $shared = [
        'phone' => $phone === null ? null : (SmsNumbers::normalize($phone) ?? $phone),
        'gender' => $attributes['gender'] ?? 'male',
        'age' => $attributes['age'] ?? null,
        'blood_group' => $attributes['blood_group'] ?? null,
        'date_of_birth' => $attributes['date_of_birth'] ?? null,
    ];

    $patient = app(PatientService::class)->attach(
        $doctorId,
        $attributes['name'],
        $shared,
        Arr::only($attributes, ['weight', 'height', 'allergies', 'conditions', 'email', 'city', 'address', 'guardian_name', 'guardian_phone', 'notes']),
        $attributes['uuid'] ?? null,
        $attributes['code'] ?? null,
    );

    if (isset($attributes['created_at'])) {
        DoctorPatient::query()->where('doctor_id', $doctorId)->where('patient_id', $patient->id)
            ->update(['created_at' => $attributes['created_at'], 'updated_at' => $attributes['created_at']]);
    }

    return $patient;
}
