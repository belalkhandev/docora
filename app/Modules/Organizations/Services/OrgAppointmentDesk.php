<?php

namespace App\Modules\Organizations\Services;

use App\Modules\Appointments\Data\AppointmentData;
use App\Modules\Appointments\Data\AppointmentInputData;
use App\Modules\Appointments\Enums\AppointmentStatus;
use App\Modules\Appointments\Services\AppointmentService;
use App\Modules\Organizations\Support\OrgScope;

/** Appointments taken by an organization's staff, each written to the organization's activity. */
final readonly class OrgAppointmentDesk
{
    public function __construct(private ManagedChambers $chambers, private AppointmentService $appointments, private OrgActivityLogger $activity) {}

    public function book(OrgScope $scope, AppointmentInputData $data): AppointmentData
    {
        return $this->log($scope, 'appointment.booked', $this->appointments->create($this->chambers->scopeForChamber($scope, $data->chamber_id), $data));
    }

    public function update(OrgScope $scope, int $id, AppointmentInputData $data): AppointmentData
    {
        return $this->log($scope, 'appointment.updated', $this->appointments->update($this->chambers->scopeForAppointment($scope, $id), $id, $data));
    }

    public function changeStatus(OrgScope $scope, int $id, AppointmentStatus $status): AppointmentData
    {
        return $this->log($scope, 'appointment.status', $this->appointments->changeStatus($this->chambers->scopeForAppointment($scope, $id), $id, $status), ['status' => $status->value]);
    }

    /** @param  array<string, mixed>  $extra */
    private function log(OrgScope $scope, string $action, AppointmentData $appointment, array $extra = []): AppointmentData
    {
        $this->activity->log($scope->organizationId(), $scope->userId, $action, null, ['appointment_id' => $appointment->id, 'reference' => $appointment->reference, ...$extra]);

        return $appointment;
    }
}
