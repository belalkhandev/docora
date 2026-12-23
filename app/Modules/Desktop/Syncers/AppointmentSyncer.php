<?php

namespace App\Modules\Desktop\Syncers;

use App\Modules\Appointments\Enums\AppointmentStatus;
use App\Modules\Appointments\Enums\VisitType;
use App\Modules\Appointments\Models\Appointment;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Desktop\Enums\SyncType;
use App\Modules\Notifications\Jobs\NotifyNewAppointment;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class AppointmentSyncer extends BaseSyncer
{
    private const array FIELDS = [
        'reference', 'chamber_id', 'patient_name', 'patient_phone', 'patient_age', 'patient_age_months', 'patient_age_days',
        'patient_dob', 'patient_gender', 'patient_weight', 'patient_height', 'patient_blood_group', 'reason', 'date',
        'visit_type', 'serial', 'expected_time', 'status', 'source',
    ];

    public function type(): SyncType
    {
        return SyncType::Appointment;
    }

    public function export(Model $model): array
    {
        $data = $model->only(self::FIELDS);
        $data['status'] = $model->status->value;
        $data['visit_type'] = $model->visit_type->value;
        $data['date'] = $model->date->toDateString();
        $data['patient_dob'] = $model->patient_dob?->toDateString();

        return $this->envelope($model, $data);
    }

    public function rules(): array
    {
        return [
            'reference' => ['required', 'string', 'max:20'],
            'chamber_id' => ['required', 'integer'],
            'patient_name' => ['required', 'string', 'max:120'],
            'patient_phone' => ['required', 'string', 'max:20'],
            'patient_age' => ['nullable', 'integer', 'between:0,150'],
            'patient_age_months' => ['nullable', 'integer', 'between:0,11'],
            'patient_age_days' => ['nullable', 'integer', 'between:0,30'],
            'patient_dob' => ['nullable', 'date_format:Y-m-d'],
            'patient_gender' => ['required', 'in:female,male,other'],
            'patient_weight' => ['nullable', 'numeric', 'between:0,999'],
            'patient_height' => ['nullable', 'numeric', 'between:0,999'],
            'patient_blood_group' => ['nullable', 'in:A+,A-,B+,B-,AB+,AB-,O+,O-'],
            'reason' => ['nullable', 'string', 'max:500'],
            'date' => ['required', 'date_format:Y-m-d'],
            'visit_type' => ['sometimes', Rule::enum(VisitType::class)],
            'serial' => ['nullable', 'integer', 'min:1'],
            'expected_time' => ['nullable', 'date_format:H:i:s'],
            'status' => ['required', Rule::enum(AppointmentStatus::class)],
            'source' => ['nullable', 'string', 'max:10'],
        ];
    }

    public function store(int $doctorId, ?Model $existing, string $uuid, array $data): Model
    {
        if (! Chamber::query()->where('doctor_id', $doctorId)->whereKey($data['chamber_id'])->exists()) {
            throw ValidationException::withMessages(['chamber_id' => 'Chamber does not belong to this doctor.']);
        }

        $reference = Appointment::query()->where('reference', $data['reference'])
            ->when($existing, fn ($query) => $query->whereKeyNot($existing->getKey()))->exists();

        if ($reference) {
            throw ValidationException::withMessages(['reference' => 'Reference is already used.']);
        }

        $appointment = $existing ?? new Appointment(['doctor_id' => $doctorId, 'uuid' => $uuid]);
        $data['source'] = $data['source'] ?? 'desktop';
        $data['serial'] = $this->serial($appointment, $data);

        foreach (['patient_age', 'patient_age_months', 'patient_age_days'] as $field) {
            $data[$field] = (int) ($data[$field] ?? 0);
        }

        $saved = $this->save($appointment, $data);

        if ($existing === null && $data['date'] >= CarbonImmutable::now()->toDateString()) {
            NotifyNewAppointment::dispatch($saved->getKey(), auth()->id());
        }

        return $saved;
    }

    private function serial(Appointment $appointment, array $data): ?int
    {
        if (empty($data['serial'])) {
            return null;
        }

        $series = (isset($data['visit_type']) ? VisitType::from($data['visit_type']) : $appointment->visit_type)->series();

        $taken = Appointment::query()
            ->where('chamber_id', $data['chamber_id'])
            ->where('date', $data['date'])
            ->where('serial_series', $series)
            ->where('serial', $data['serial'])
            ->when($appointment->exists, fn ($query) => $query->whereKeyNot($appointment->getKey()))
            ->exists();

        if (! $taken) {
            return (int) $data['serial'];
        }

        return (int) Appointment::query()
            ->where('chamber_id', $data['chamber_id'])
            ->where('date', $data['date'])
            ->where('serial_series', $series)
            ->max('serial') + 1;
    }
}
