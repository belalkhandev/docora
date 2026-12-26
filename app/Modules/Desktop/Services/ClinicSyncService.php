<?php

namespace App\Modules\Desktop\Services;

use App\Modules\Appointments\Models\Appointment;
use App\Modules\Appointments\Queries\ScopedAppointments;
use App\Modules\Desktop\Enums\SyncType;
use App\Modules\Desktop\Models\Device;
use App\Modules\Desktop\Models\SyncAlias;
use App\Modules\Desktop\Support\SyncRejected;
use App\Modules\Desktop\Syncers\AppointmentSyncer;
use App\Modules\Desktop\Syncers\PatientBillExporter;
use App\Modules\Doctors\Support\DoctorScope;
use App\Modules\Organizations\Data\PatientBillInputData;
use App\Modules\Organizations\Enums\OrgPermission;
use App\Modules\Organizations\Enums\PatientPaymentMethod;
use App\Modules\Organizations\Models\PatientBill;
use App\Modules\Organizations\Services\ManagedChambers;
use App\Modules\Organizations\Services\OrgActivityLogger;
use App\Modules\Organizations\Services\PatientBillService;
use App\Modules\Organizations\Support\OfflineBill;
use App\Modules\Organizations\Support\OrgScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Validator;

/** Sync for a clinic's front desk: the appointments of the doctors it takes appointments for, and its bills. */
final readonly class ClinicSyncService
{
    public function __construct(
        private SyncService $sync,
        private SyncFeed $feed,
        private ManagedChambers $chambers,
        private PatientBillService $bills,
        private OrgActivityLogger $activity,
        private AppointmentSyncer $appointments,
        private PatientBillExporter $exporter,
    ) {}

    public function pull(Device $device, OrgScope $scope, int $cursor, int $limit): array
    {
        $chambers = $this->chambers->ids($scope);
        $none = fn (Builder $query): Builder => $query->whereRaw('1 = 0');

        return $this->sync->page($device, $cursor, $limit, $this->scopeKey($scope, $chambers), fn (SyncType $type): array => match ($type) {
            SyncType::PatientBill => [$this->exporter, $this->exporter->query($scope->organizationId())->unless($scope->mayUse(OrgPermission::BillsManage), $none)],
            default => [$this->appointments, ScopedAppointments::inChambers($chambers)->unless($scope->mayUse(OrgPermission::AppointmentsView), $none)],
        }, $this->doctorIds($scope));
    }

    public function push(Device $device, OrgScope $scope, array $changes): array
    {
        $results = array_map(fn (array $change): array => match (SyncType::tryFrom($change['type'])) {
            SyncType::Appointment => $this->sync->attempt($device, $change, fn (): array => $this->saveAppointment($device, $scope, $change)),
            SyncType::PatientBill => $this->sync->attempt($device, $change, fn (): array => $this->saveBill($device, $scope, $change)),
            default => $this->sync->refusal($change, 'read_only', 'This record is read-only on this device.'),
        }, $changes);

        $device->update(['last_pushed_at' => now(), 'last_seen_at' => now()]);

        return ['results' => $results];
    }

    public function head(Device $device, OrgScope $scope): int
    {
        return $this->feed->head($device, $this->doctorIds($scope));
    }

    public function pendingPull(Device $device, OrgScope $scope): int
    {
        return $this->feed->count($device, $device->cursor, $this->doctorIds($scope));
    }

    /** @return list<int> */
    private function doctorIds(OrgScope $scope): array
    {
        return $this->chambers->forOrganization($scope)->pluck('doctor_id')->unique()->values()->all();
    }

    /** @param  list<int>  $chamberIds */
    private function scopeKey(OrgScope $scope, array $chamberIds): string
    {
        sort($chamberIds);

        return sha1((string) json_encode([$scope->organizationId(), $chamberIds, array_map(fn (OrgPermission $permission): string => $permission->value, $scope->permissions())]));
    }

    /** By the same rules as the devices of the doctor and their assistants, within the chambers the clinic runs. */
    private function saveAppointment(Device $device, OrgScope $scope, array $change): array
    {
        $known = $this->appointmentId($change['uuid']);
        $doctor = $known === null
            ? $this->chambers->scopeForChamber($scope, (int) ($change['data']['chamber_id'] ?? 0))
            : ($this->doctorOf($scope, $known) ?? throw SyncRejected::notAllowed());
        $answer = $this->sync->save($device, $doctor, $this->appointments, $change);

        if ($answer['status'] === 'applied' && ! ($answer['repeated'] ?? false) && isset($answer['record'])) {
            $this->activity->log($scope->organizationId(), $scope->userId, $known === null ? 'appointment.booked' : 'appointment.updated', null, ['appointment_id' => $answer['online_id'], 'reference' => $answer['record']['reference']]);
        }

        return $answer;
    }

    /**
     * The money was taken already, so a bill is not refused for something that changed since then, such as a doctor who
     * left. It is refused when the person may not make it at all.
     */
    private function saveBill(Device $device, OrgScope $scope, array $change): array
    {
        if ($change['operation'] !== 'upsert' || ! $scope->mayUse(OrgPermission::BillsManage)) {
            throw SyncRejected::notAllowed();
        }

        $data = $change['data'] ?? [];
        ['temporary_number' => $number] = Validator::make($data, [
            'temporary_number' => ['required', 'string', 'max:16', 'regex:/^[A-Z0-9]{4}-\d{4,}$/', "starts_with:{$device->code}-"],
            'doctor_name' => ['nullable', 'string', 'max:150'],
        ])->validate();
        $input = PatientBillInputData::validateAndCreate([
            ...array_intersect_key($data, array_flip(['patient_name', 'patient_phone', 'patient_age', 'patient_gender', 'items', 'discount', 'discount_reason'])),
            'request_key' => $change['uuid'],
            'appointment_id' => isset($data['appointment_uuid']) ? $this->billedAppointment($scope, $data['appointment_uuid']) : null,
            'doctor_id' => $this->memberDoctor($scope, $data['doctor_id'] ?? null),
            'pay_amount' => $data['paid'] ?? 0,
            'pay_method' => PatientPaymentMethod::Cash->value,
        ]);
        $id = $this->bills->create($scope, $input, new OfflineBill($number, $this->sync->madeAt($change), $data['doctor_name'] ?? null))->id;
        /** @var PatientBill $bill */
        $bill = $this->exporter->query($scope->organizationId())->findOrFail($id);

        return ['status' => 'applied', 'record' => $this->exporter->export($bill), 'online_id' => $bill->id, 'version' => $this->sync->version(SyncType::PatientBill, $bill), 'merged' => false, 'message' => null];
    }

    private function appointmentId(string $uuid): ?int
    {
        return Appointment::query()->where('uuid', $uuid)->value('id')
            ?? SyncAlias::query()->where('syncable_type', SyncType::Appointment->value)->where('uuid', $uuid)->value('syncable_id');
    }

    private function doctorOf(OrgScope $scope, int $appointmentId): ?DoctorScope
    {
        return ScopedAppointments::inChambers($this->chambers->ids($scope))->whereKey($appointmentId)->exists() ? $this->chambers->scopeForAppointment($scope, $appointmentId) : null;
    }

    /** Null when the clinic no longer runs that chamber. An unknown one has not been sent yet. */
    private function billedAppointment(OrgScope $scope, string $uuid): ?int
    {
        $id = $this->appointmentId($uuid) ?? throw new SyncRejected('missing', __('desktop::messages.related_missing'));

        return $this->doctorOf($scope, $id) === null ? null : $id;
    }

    private function memberDoctor(OrgScope $scope, mixed $doctorId): ?int
    {
        return is_numeric($doctorId) && in_array((int) $doctorId, array_column($this->bills->doctors($scope->organizationId()), 'id'), true) ? (int) $doctorId : null;
    }
}
