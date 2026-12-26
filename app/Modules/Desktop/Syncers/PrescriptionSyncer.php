<?php

namespace App\Modules\Desktop\Syncers;

use App\Modules\Appointments\Models\Appointment;
use App\Modules\Assistants\Enums\AssistantPermission;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Desktop\Enums\SyncType;
use App\Modules\Desktop\Support\SyncRejected;
use App\Modules\Doctors\Support\DoctorScope;
use App\Modules\Prescriptions\Enums\RxStatus;
use App\Modules\Prescriptions\Models\DoctorPatient;
use App\Modules\Prescriptions\Models\Prescription;
use App\Modules\Prescriptions\Services\PatientService;
use App\Modules\Prescriptions\Services\PrescriptionService;
use App\Modules\Prescriptions\Support\PrescriptionRef;
use App\Modules\Prescriptions\Support\RxDefaults;
use App\Modules\Prescriptions\Support\RxRules;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class PrescriptionSyncer extends BaseSyncer
{
    public function __construct(
        private readonly PatientSyncer $patients = new PatientSyncer,
        private readonly AppointmentSyncer $appointments = new AppointmentSyncer,
    ) {}

    public function type(): SyncType
    {
        return SyncType::Prescription;
    }

    public function visible(DoctorScope $scope): Builder
    {
        return app(PrescriptionService::class)->visible($scope);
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
            'submitted_at' => $model->submitted_at?->toIso8601String(),
            'finalized_at' => $model->finalized_at?->toIso8601String(),
            'void_reason' => $model->void_reason,
            'ref' => $model->getAttribute('ref'),
        ]);
    }

    public function rules(array $data): array
    {
        return [
            'patient_uuid' => ['nullable', 'required_without:appointment_uuid', 'uuid'],
            'appointment_uuid' => ['nullable', 'uuid'],
            'chamber_id' => ['nullable', 'integer'],
            'amends_uuid' => ['nullable', 'uuid'],
            'follow_up_of_uuid' => ['nullable', 'uuid'],
            'number' => ['nullable', 'string', 'max:30'],
            'status' => ['required', Rule::enum(RxStatus::class)],
            'revision' => ['required', 'integer', 'min:1'],
            'lock_version' => ['required', 'integer', 'min:1'],
            'date' => ['required', 'date_format:Y-m-d'],
            ...RxRules::content(),
            'submitted_at' => ['nullable', 'date'],
            'finalized_at' => ['nullable', 'date'],
            'void_reason' => ['nullable', 'string', 'max:255'],
            'ref' => ['nullable', 'string', 'regex:'.PrescriptionRef::PATTERN],
        ];
    }

    /** A saved prescription never goes back to a draft, and a cancelled one never comes back. */
    public function isAhead(Model $existing, array $data): bool
    {
        $order = [RxStatus::Draft->value => 0, RxStatus::Finalized->value => 1, RxStatus::Voided->value => 2];

        return $order[$existing->status->value] > ($order[$data['status'] ?? ''] ?? 0);
    }

    public function store(DoctorScope $scope, ?Model $existing, string $uuid, array $data, CarbonImmutable $madeAt): Model
    {
        /** @var Prescription|null $existing */
        $status = RxStatus::from($data['status']);

        if ($existing?->status === RxStatus::Voided) {
            return $existing;
        }

        $this->assertMayWrite($scope, $existing, $status, $data);

        if ($existing !== null && $this->isLockedOn($existing, $madeAt)) {
            throw SyncRejected::locked();
        }

        if ($status === RxStatus::Finalized && RxDefaults::isBlank(RxDefaults::normalize($data['content']))) {
            throw ValidationException::withMessages(['content' => __('prescriptions::messages.empty')]);
        }

        $appointment = $this->appointment($scope, $data['appointment_uuid'] ?? null);
        $amends = $this->related($scope->doctorId, $data['amends_uuid'] ?? null);
        $followUpOf = $this->related($scope->doctorId, $data['follow_up_of_uuid'] ?? null);
        $firstSave = $status === RxStatus::Finalized && ($existing === null || $existing->status === RxStatus::Draft);

        if ($firstSave && $amends?->status === RxStatus::Finalized && $this->isLockedOn($amends, $madeAt)) {
            throw SyncRejected::locked();
        }

        $prescription = $this->save($existing ?? new Prescription(['doctor_id' => $scope->doctorId, 'uuid' => $uuid, 'ref' => $data['ref'] ?? null, 'created_by_user_id' => $scope->userId]), [
            'patient_id' => $this->patientId($scope, $data['patient_uuid'] ?? null, $appointment),
            'appointment_id' => $appointment?->id,
            'chamber_id' => $this->chamberId($scope, $data['chamber_id'] ?? null),
            'amends_id' => $amends?->id,
            'follow_up_of_id' => $followUpOf?->id,
            'number' => $this->number($scope, $existing, $data['number'] ?? null),
            'status' => $status,
            'revision' => $data['revision'],
            'lock_version' => $existing === null ? $data['lock_version'] : max($existing->lock_version + 1, $data['lock_version']),
            'date' => $data['date'],
            'content' => $data['content'],
            'finalized_at' => $status === RxStatus::Draft ? null : ($existing?->finalized_at ?? $this->finalizedAt($data, $madeAt)),
            'void_reason' => $data['void_reason'] ?? null,
            ...$this->submission($scope, $data),
        ]);

        if ($status === RxStatus::Finalized) {
            app(PrescriptionService::class)->afterSync($scope, $prescription, $firstSave);
        }

        return $prescription->refresh();
    }

    /** @param  array<string, mixed>  $data */
    private function assertMayWrite(DoctorScope $scope, ?Prescription $existing, RxStatus $status, array $data): void
    {
        if (! $scope->isAssistant()) {
            return;
        }

        $this->requires($scope, AssistantPermission::PrescriptionsDraft);

        $isDraft = $status === RxStatus::Draft && ($existing === null || $existing->status === RxStatus::Draft);
        $startsFromSaved = $existing === null && (filled($data['amends_uuid'] ?? null) || filled($data['follow_up_of_uuid'] ?? null));

        if (! $isDraft || $startsFromSaved || (isset($data['chamber_id']) && ! $scope->allows((int) $data['chamber_id']))) {
            throw SyncRejected::notAllowed();
        }

        if (empty($data['chamber_id'])) {
            throw ValidationException::withMessages(['chamber_id' => __('prescriptions::messages.chamber_required')]);
        }
    }

    /** Judged by the day the change was made, so an edit made on the same day still counts when it is sent days later. */
    private function isLockedOn(Prescription $prescription, CarbonImmutable $madeAt): bool
    {
        return $prescription->status === RxStatus::Finalized
            && $prescription->finalized_at !== null
            && $prescription->finalized_at->lt($madeAt->startOfDay());
    }

    /** @param  array<string, mixed>  $data */
    private function finalizedAt(array $data, CarbonImmutable $madeAt): CarbonImmutable
    {
        $claimed = isset($data['finalized_at']) ? CarbonImmutable::parse($data['finalized_at'])->setTimezone(config('app.timezone')) : $madeAt;

        return $claimed->min(now());
    }

    /**
     * An assistant's change takes back the submission, as online, unless it submits again.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function submission(DoctorScope $scope, array $data): array
    {
        if (! $scope->isAssistant()) {
            return [];
        }

        return filled($data['submitted_at'] ?? null)
            ? ['submitted_at' => now(), 'submitted_by_user_id' => $scope->userId]
            : ['submitted_at' => null, 'submitted_by_user_id' => null];
    }

    /** The number is on paper the patient already holds, so once given it stays. */
    private function number(DoctorScope $scope, ?Prescription $existing, ?string $number): ?string
    {
        if ($existing?->number !== null || blank($number)) {
            return $existing?->number;
        }

        if (Prescription::withTrashed()->where('doctor_id', $scope->doctorId)->where('number', $number)->exists()) {
            throw ValidationException::withMessages(['number' => __('desktop::messages.number_used')]);
        }

        return $number;
    }

    private function patientId(DoctorScope $scope, ?string $uuid, ?Appointment $appointment): int
    {
        if ($uuid === null) {
            return app(PatientService::class)->fromAppointment($scope, $appointment)->id;
        }

        $patient = $this->patients->find($scope->doctorId, $uuid);

        if ($patient === null) {
            throw $this->patients->wasDeleted($scope->doctorId, $uuid)
                ? new SyncRejected('patient_deleted', __('desktop::messages.patient_deleted'))
                : new SyncRejected('missing', __('desktop::messages.patient_missing'));
        }

        return $patient->patient_id;
    }

    private function appointment(DoctorScope $scope, ?string $uuid): ?Appointment
    {
        if ($uuid === null) {
            return null;
        }

        $appointment = $this->appointments->find($scope->doctorId, $uuid) ?? throw new SyncRejected('missing', __('desktop::messages.related_missing'));

        if (! $scope->allows($appointment->chamber_id)) {
            throw SyncRejected::notAllowed();
        }

        return $appointment;
    }

    private function related(int $doctorId, ?string $uuid): ?Prescription
    {
        if ($uuid === null) {
            return null;
        }

        return Prescription::withTrashed()->where('doctor_id', $doctorId)->where('uuid', $uuid)->first()
            ?? throw new SyncRejected('missing', __('desktop::messages.related_missing'));
    }

    private function chamberId(DoctorScope $scope, ?int $chamberId): ?int
    {
        return $chamberId !== null && Chamber::query()->where('doctor_id', $scope->doctorId)->whereKey($chamberId)->exists() ? $chamberId : null;
    }
}
