<?php

namespace App\Modules\Organizations\Services;

use App\Modules\Chambers\Data\ChamberData;
use App\Modules\Chambers\Data\ChamberInputData;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Chambers\Services\ChamberService;
use App\Modules\Organizations\Enums\MembershipStatus;
use App\Modules\Organizations\Models\OrganizationDoctor;
use App\Modules\Organizations\Support\OrgScope;

/** The chambers an organization adds for its doctors, each change written to the organization's activity. */
final readonly class OrgChamberDesk
{
    public function __construct(private ChamberService $chambers, private OrgActivityLogger $activity) {}

    public function membership(OrgScope $scope, int $id): OrganizationDoctor
    {
        return OrganizationDoctor::query()
            ->with('doctor')
            ->where('organization_id', $scope->organizationId())
            ->where('status', MembershipStatus::Active->value)
            ->where('appointments_enabled', true)
            ->findOrFail($id);
    }

    /** @return list<ChamberData> */
    public function of(OrganizationDoctor $membership): array
    {
        return Chamber::query()
            ->where('doctor_id', $membership->doctor_id)
            ->where('organization_id', $membership->organization_id)
            ->with(['area.city', 'hospital:id,slug,name,name_bn'])
            ->orderBy('position')
            ->get()
            ->map(ChamberData::fromModel(...))->all();
    }

    public function add(OrgScope $scope, int $membershipId, ChamberInputData $data): void
    {
        $membership = $this->membership($scope, $membershipId);
        $chamber = $this->chambers->create($membership->doctor_id, $data, $scope->organizationId());
        $this->log($scope, 'chamber.added', $membership, $chamber->name);
    }

    public function update(OrgScope $scope, int $membershipId, int $id, ChamberInputData $data): void
    {
        $membership = $this->owning($scope, $membershipId, $id);
        $chamber = $this->chambers->update($membership->doctor_id, $id, $data);
        $this->log($scope, 'chamber.updated', $membership, $chamber->name);
    }

    public function setActive(OrgScope $scope, int $membershipId, int $id, bool $active): void
    {
        $membership = $this->owning($scope, $membershipId, $id);
        $chamber = $this->chambers->setActive($membership->doctor_id, $id, $active);
        $this->log($scope, 'chamber.updated', $membership, $chamber->name);
    }

    public function delete(OrgScope $scope, int $membershipId, int $id): void
    {
        $membership = $this->owning($scope, $membershipId, $id);
        $name = $this->chambers->find($membership->doctor_id, $id)->name;
        $this->chambers->delete($membership->doctor_id, $id);
        $this->log($scope, 'chamber.deleted', $membership, $name);
    }

    private function owning(OrgScope $scope, int $membershipId, int $chamberId): OrganizationDoctor
    {
        $membership = $this->membership($scope, $membershipId);

        abort_unless(Chamber::query()->whereKey($chamberId)->where('doctor_id', $membership->doctor_id)->where('organization_id', $scope->organizationId())->exists(), 404);

        return $membership;
    }

    private function log(OrgScope $scope, string $action, OrganizationDoctor $membership, string $name): void
    {
        $this->activity->log($scope->organizationId(), $scope->userId, $action, $membership, ['chamber' => $name]);
    }
}
