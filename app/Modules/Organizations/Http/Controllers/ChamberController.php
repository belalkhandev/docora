<?php

namespace App\Modules\Organizations\Http\Controllers;

use App\Modules\Catalog\Services\CatalogService;
use App\Modules\Chambers\Data\ChamberInputData;
use App\Modules\Hospitals\Services\HospitalService;
use App\Modules\Organizations\Services\OrgChamberDesk;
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
    public function __construct(private readonly OrgChamberDesk $desk) {}

    public function index(int $membershipId, OrgScope $scope, CatalogService $catalog, HospitalService $hospitals): Response
    {
        $membership = $this->desk->membership($scope, $membershipId);

        return Inertia::render('Org/Doctors/Chambers', [
            'membershipId' => $membership->id,
            'doctor' => ['name' => $membership->doctor->fullName()],
            'chambers' => $this->desk->of($membership),
            'areas' => $catalog->areas(),
            'hospitals' => $hospitals->options(),
        ]);
    }

    public function store(int $membershipId, ChamberInputData $data, OrgScope $scope): RedirectResponse
    {
        $this->desk->add($scope, $membershipId, $data);

        return back()->with('success', __('dashboard::messages.chamber_saved'));
    }

    public function update(int $membershipId, int $id, ChamberInputData $data, OrgScope $scope): RedirectResponse
    {
        $this->desk->update($scope, $membershipId, $id, $data);

        return back()->with('success', __('dashboard::messages.chamber_saved'));
    }

    public function active(int $membershipId, int $id, Request $request, OrgScope $scope): RedirectResponse
    {
        $active = (bool) $request->validate(['active' => ['required', 'boolean']])['active'];
        $this->desk->setActive($scope, $membershipId, $id, $active);

        return back()->with('success', __($active ? 'dashboard::messages.chamber_on' : 'dashboard::messages.chamber_off'));
    }

    public function destroy(int $membershipId, int $id, OrgScope $scope): RedirectResponse
    {
        $this->desk->delete($scope, $membershipId, $id);

        return back()->with('success', __('dashboard::messages.chamber_deleted'));
    }
}
