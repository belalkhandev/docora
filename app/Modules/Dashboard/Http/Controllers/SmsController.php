<?php

namespace App\Modules\Dashboard\Http\Controllers;

use App\Modules\Dashboard\Http\Controllers\Concerns\OwnsSmsAccount;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Doctors\Support\DoctorScope;
use App\Modules\Prescriptions\Models\Patient;
use App\Modules\Sms\Http\Controllers\SmsPanelController;

final class SmsController extends SmsPanelController
{
    use OwnsSmsAccount;

    protected function pages(): string
    {
        return 'Dashboard/Sms';
    }

    protected function senderName(): string
    {
        return Doctor::query()->findOrFail($this->doctorId(), ['id', 'title', 'first_name', 'last_name'])->fullName();
    }

    protected function people(): array
    {
        return Patient::query()
            ->join('doctor_patient', 'doctor_patient.patient_id', '=', 'patients.id')
            ->where('doctor_patient.doctor_id', $this->doctorId())
            ->whereNull('doctor_patient.deleted_at')
            ->whereNotNull('patients.phone')
            ->where('patients.phone', '!=', '')
            ->orderByDesc('doctor_patient.id')
            ->limit(self::MAX_RECIPIENTS)
            ->get(['patients.id', 'patients.name', 'patients.phone', 'doctor_patient.code'])
            ->map(fn (Patient $patient): array => ['id' => $patient->id, 'name' => $patient->name, 'phone' => $patient->phone, 'code' => $patient->code])
            ->all();
    }

    protected function peopleByIds(array $ids): array
    {
        return Patient::query()
            ->whereHas('links', fn ($link) => $link->where('doctor_id', $this->doctorId()))
            ->whereIn('id', $ids)
            ->whereNotNull('phone')
            ->where('phone', '!=', '')
            ->orderBy('id')
            ->get(['id', 'name', 'phone'])
            ->map(fn (Patient $patient): array => ['name' => (string) $patient->name, 'phone' => (string) $patient->phone])
            ->all();
    }

    protected function namesByPhone(array $phones): array
    {
        return Patient::query()
            ->whereHas('links', fn ($link) => $link->where('doctor_id', $this->doctorId()))
            ->whereIn('phone', $phones)
            ->orderByDesc('id')
            ->pluck('name', 'phone')
            ->map(fn ($name): string => (string) $name)
            ->all();
    }

    private function doctorId(): int
    {
        return app(DoctorScope::class)->doctorId;
    }
}
