<?php

namespace App\Modules\Desktop\Syncers;

use App\Modules\Appointments\Enums\AppointmentStatus;
use App\Modules\Appointments\Enums\VisitType;
use App\Modules\Appointments\Models\Appointment;
use App\Modules\Appointments\Queries\ScopedAppointments;
use App\Modules\Appointments\Services\SerialIssuer;
use App\Modules\Assistants\Enums\AssistantPermission;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Desktop\Enums\SyncType;
use App\Modules\Desktop\Support\SyncRejected;
use App\Modules\Doctors\Support\DoctorScope;
use App\Modules\Notifications\Jobs\NotifyNewAppointment;
use App\Modules\Sms\Support\SmsNumbers;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class AppointmentSyncer extends BaseSyncer
{
    private const array FIELDS = [
        'reference', 'chamber_id', 'patient_name', 'patient_phone', 'patient_age', 'patient_age_months', 'patient_age_days',
        'patient_dob', 'patient_gender', 'patient_weight', 'patient_height', 'patient_blood_group', 'reason', 'date', 'session',
        'visit_type', 'serial', 'expected_time', 'status', 'source',
    ];

    /** Changing one of these is a status change, or the server's own bookkeeping, and not an edit of the booking. */
    private const array NOT_AN_EDIT = ['status', 'serial', 'expected_time', 'source'];

    public function type(): SyncType
    {
        return SyncType::Appointment;
    }

    public function visible(DoctorScope $scope): Builder
    {
        return ScopedAppointments::for($scope)->when(! $scope->can(AssistantPermission::AppointmentsView), fn (Builder $query) => $query->whereRaw('1 = 0'));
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

    public function rules(array $data): array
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
            'session' => ['nullable', 'integer', 'between:0,2'],
            'visit_type' => ['sometimes', Rule::enum(VisitType::class)],
            'serial' => ['nullable', 'integer', 'min:1'],
            'expected_time' => ['nullable', 'date_format:H:i:s'],
            'status' => ['required', Rule::enum(AppointmentStatus::class)],
            'source' => ['nullable', 'string', 'max:10'],
        ];
    }

    public function store(DoctorScope $scope, ?Model $existing, string $uuid, array $data, CarbonImmutable $madeAt): Model
    {
        /** @var Appointment|null $existing */
        if (! $scope->allows((int) $data['chamber_id'])) {
            throw SyncRejected::notAllowed();
        }

        $chamber = Chamber::query()->where('doctor_id', $scope->doctorId)->lockForUpdate()->find($data['chamber_id'])
            ?? throw ValidationException::withMessages(['chamber_id' => __('desktop::messages.chamber_missing')]);

        $data['patient_phone'] = SmsNumbers::normalize($data['patient_phone']) ?? $data['patient_phone'];

        if ($existing === null && ($booked = $this->alreadyBooked($chamber, $data)) !== null) {
            return $this->catchUp($scope, $booked, AppointmentStatus::from($data['status']));
        }

        $referenceTaken = Appointment::query()->where('reference', $data['reference'])
            ->when($existing, fn (Builder $query) => $query->whereKeyNot($existing->getKey()))->exists();

        if ($referenceTaken) {
            throw ValidationException::withMessages(['reference' => 'Reference is already used.']);
        }

        foreach (['patient_age', 'patient_age_months', 'patient_age_days'] as $field) {
            $data[$field] = (int) ($data[$field] ?? 0);
        }

        $before = $existing?->status;
        $appointment = $existing ?? new Appointment(['doctor_id' => $scope->doctorId, 'uuid' => $uuid]);
        $appointment->fill([...$data, 'source' => $data['source'] ?? $existing?->source ?? 'desktop']);

        $this->assertMayWrite($scope, $appointment, $before);
        $this->settleSerial($appointment, $chamber);

        if ($appointment->status === AppointmentStatus::Cancelled) {
            $appointment->called_at = null;
        }

        $appointment->save();

        if ($existing === null && $data['date'] >= CarbonImmutable::now()->toDateString()) {
            NotifyNewAppointment::dispatch($appointment->getKey(), $scope->userId);
        }

        return $appointment->refresh();
    }

    /** The same person booked on this day already, online or on another device. */
    private function alreadyBooked(Chamber $chamber, array $data): ?Appointment
    {
        return Appointment::query()
            ->where('chamber_id', $chamber->id)
            ->where('date', $data['date'])
            ->where('patient_phone', $data['patient_phone'])
            ->whereRaw('LOWER(TRIM(patient_name)) = ?', [mb_strtolower(trim($data['patient_name']))])
            ->where('serial_series', VisitType::from($data['visit_type'] ?? VisitType::New->value)->series())
            ->where('status', '!=', AppointmentStatus::Cancelled->value)
            ->lockForUpdate()
            ->first();
    }

    /** Keeps the booking and its serial that were there first, and only moves its status forward. */
    private function catchUp(DoctorScope $scope, Appointment $booked, AppointmentStatus $status): Appointment
    {
        $order = [AppointmentStatus::Pending->value => 0, AppointmentStatus::Confirmed->value => 1, AppointmentStatus::Completed->value => 2, AppointmentStatus::Cancelled->value => -1];

        if ($order[$status->value] <= $order[$booked->status->value]) {
            return $booked;
        }

        $before = $booked->status;
        $booked->status = $status;
        $this->assertMayWrite($scope, $booked, $before);
        $this->settleSerial($booked, $booked->chamber);
        $booked->save();

        return $booked->refresh();
    }

    private function assertMayWrite(DoctorScope $scope, Appointment $appointment, ?AppointmentStatus $before): void
    {
        $isEdit = $before === null || array_diff(array_keys($appointment->getDirty()), self::NOT_AN_EDIT) !== [];
        $changesStatus = $appointment->status !== ($before ?? AppointmentStatus::Pending);

        if ($isEdit || ($changesStatus && $appointment->status === AppointmentStatus::Cancelled)) {
            $this->requires($scope, AssistantPermission::AppointmentsBook);
        }

        if ($changesStatus && $appointment->status !== AppointmentStatus::Cancelled) {
            $this->requires($scope, AssistantPermission::AppointmentsStatus);
        }
    }

    /** Keeps the device's serial when it is free. The chamber is locked, so nobody else takes it meanwhile. */
    private function settleSerial(Appointment $appointment, Chamber $chamber): void
    {
        if ($appointment->serial === null) {
            if ($appointment->status->hasSerial()) {
                app(SerialIssuer::class)->issue($appointment, $chamber);
            }

            return;
        }

        $taken = Appointment::query()
            ->where('chamber_id', $chamber->id)
            ->where('date', $appointment->date->toDateString())
            ->where('serial_series', $appointment->visit_type->series())
            ->where('serial', $appointment->serial)
            ->when($appointment->exists, fn (Builder $query) => $query->whereKeyNot($appointment->getKey()))
            ->exists();

        if ($taken) {
            app(SerialIssuer::class)->issue($appointment, $chamber);
        }
    }
}
