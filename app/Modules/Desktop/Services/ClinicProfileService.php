<?php

namespace App\Modules\Desktop\Services;

use App\Modules\Auth\Data\AuthUserData;
use App\Modules\Auth\Models\User;
use App\Modules\Chambers\Data\ChamberData;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Desktop\Models\Device;
use App\Modules\Organizations\Enums\OrgPermission;
use App\Modules\Organizations\Services\LabTestService;
use App\Modules\Organizations\Services\ManagedChambers;
use App\Modules\Organizations\Services\PatientBillService;
use App\Modules\Organizations\Support\OrgScope;

/** What a front desk computer needs besides the appointments and bills, to go on without internet. */
final readonly class ClinicProfileService
{
    public function __construct(
        private ManagedChambers $chambers,
        private PatientBillService $bills,
        private LabTestService $labTests,
        private DeviceService $devices,
    ) {}

    public function for(User $user, OrgScope $scope, Device $device): array
    {
        $organization = $scope->organization;
        $maySee = $scope->mayUse(OrgPermission::AppointmentsView) || $scope->mayUse(OrgPermission::AppointmentsManage);
        $mayBill = $scope->mayUse(OrgPermission::BillsManage);

        return [
            'user' => AuthUserData::fromModel($user)->toArray(),
            'organization' => ['id' => $organization->id, 'name' => $organization->name, 'letterhead' => $organization->receiptHead()],
            'permissions' => array_values(array_map(fn (OrgPermission $permission): string => $permission->value, array_filter($scope->permissions(), $scope->mayUse(...)))),
            'chambers' => $maySee ? $this->chambers->forOrganization($scope)->map(fn (Chamber $chamber): array => [
                ...ChamberData::fromModel($chamber)->toArray(), 'doctor_id' => $chamber->doctor_id, 'doctor_name' => $chamber->doctor->fullName(),
            ])->values()->all() : [],
            'doctors' => $mayBill ? $this->bills->doctors($organization->id) : [],
            'lab_tests' => $mayBill ? $this->labTests->offered($organization->id) : [],
            'takes_bookings' => $device->takes_bookings,
            'booking_device' => $this->devices->bookingDevice($organization->id)?->user?->name,
        ];
    }
}
