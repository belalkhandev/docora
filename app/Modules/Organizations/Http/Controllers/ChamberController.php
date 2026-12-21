<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Http\Controllers;

use App\Modules\Catalog\Services\CatalogService;
use App\Modules\Chambers\Data\ChamberData;
use App\Modules\Chambers\Data\ChamberInputData;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Chambers\Services\ChamberService;
use App\Modules\Hospitals\Services\HospitalService;
use App\Modules\Organizations\Enums\MembershipStatus;
use App\Modules\Organizations\Models\OrganizationDoctor;
use App\Modules\Organizations\Services\OrgActivityLogger;
use App\Modules\Organizations\Support\OrgScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The chambers an organization runs for a member doctor. The doctor's own chambers stay out of reach.
 */
final class ChamberController extends Controller
{
    public function __construct(private readonly ChamberService $chambers, private readonly OrgActivityLogger $activity) {}

    public function index(int $membershipId, OrgScope $scope, CatalogService $catalog, HospitalService $hospitals): Response
    {
        $membership = $this->membership($scope, $membershipId);

        return Inertia::render('Org/Doctors/Chambers', [
            'membershipId' => $membership->id,
            'doctor' => ['name' => $membership->doctor->fullName()],
            'chambers' => Chamber::query()
                ->where('doctor_id', $membership->doctor_id)
                ->where('organization_id', $scope->organizationId())
                ->with(['area.city', 'hospital:id,slug,name,name_bn'])
                ->orderBy('position')
                ->get()
                ->map(ChamberData::fromModel(...))->all(),
            'areas' => $catalog->areas(),
            'hospitals' => $hospitals->options(),
        ]);
    }

    public function store(int $membershipId, ChamberInputData $data, OrgScope $scope): RedirectResponse
    {
        $membership = $this->membership($scope, $membershipId);
        $chamber = $this->chambers->create($membership->doctor_id, $data, $scope->organizationId());
        $this->log($scope, 'chamber.added', $membership, $chamber->name);

        return back()->with('success', __('dashboard::messages.chamber_saved'));
    }

    public function update(int $membershipId, int $id, ChamberInputData $data, OrgScope $scope): RedirectResponse
    {
        $membership = $this->owning($scope, $membershipId, $id);
        $chamber = $this->chambers->update($membership->doctor_id, $id, $data);
        $this->log($scope, 'chamber.updated', $membership, $chamber->name);

        return back()->with('success', __('dashboard::messages.chamber_saved'));
    }

    public function active(int $membershipId, int $id, Request $request, OrgScope $scope): RedirectResponse
    {
        $active = (bool) $request->validate(['active' => ['required', 'boolean']])['active'];
        $membership = $this->owning($scope, $membershipId, $id);
        $chamber = $this->chambers->setActive($membership->doctor_id, $id, $active);
        $this->log($scope, 'chamber.updated', $membership, $chamber->name);

        return back()->with('success', __($active ? 'dashboard::messages.chamber_on' : 'dashboard::messages.chamber_off'));
    }

    public function destroy(int $membershipId, int $id, OrgScope $scope): RedirectResponse
    {
        $membership = $this->owning($scope, $membershipId, $id);
        $name = $this->chambers->find($membership->doctor_id, $id)->name;
        $this->chambers->delete($membership->doctor_id, $id);
        $this->log($scope, 'chamber.deleted', $membership, $name);

        return back()->with('success', __('dashboard::messages.chamber_deleted'));
    }

    private function membership(OrgScope $scope, int $id): OrganizationDoctor
    {
        return OrganizationDoctor::query()
            ->with('doctor')
            ->where('organization_id', $scope->organizationId())
            ->where('status', MembershipStatus::Active->value)
            ->where('appointments_enabled', true)
            ->findOrFail($id);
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
