<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Http\Controllers;

use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Doctors\Support\DoctorScope;
use App\Modules\Organizations\Models\OrganizationDoctor;
use App\Modules\Organizations\Models\OrganizationInvitation;
use App\Modules\Organizations\Services\InvitationService;
use App\Modules\Organizations\Services\MembershipService;
use App\Modules\Organizations\Services\OrganizationDirectory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The doctor's side: open invitations, joined organizations, leave.
 */
final class DoctorOrganizationController extends Controller
{
    public function __construct(
        private readonly InvitationService $invitations,
        private readonly MembershipService $memberships,
        private readonly OrganizationDirectory $directory,
    ) {}

    public function index(DoctorScope $scope): Response
    {
        $doctor = $this->doctor($scope);

        $this->invitations->claimFromSession($doctor);

        return Inertia::render('Dashboard/Organizations/Index', [
            'invitations' => $this->directory->openInvitationsFor($doctor)
                ->with('organization:id,name,type')
                ->latest('id')
                ->get()
                ->map(fn (OrganizationInvitation $invitation): array => [
                    'id' => $invitation->id,
                    'organization' => $invitation->organization->name,
                    'type' => $invitation->organization->type->label(),
                    'expires_at' => $invitation->expires_at->toIso8601String(),
                ])->values()->all(),
            'memberships' => $this->memberships->activeFor($doctor)->map(fn (OrganizationDoctor $membership): array => [
                'organization_id' => $membership->organization_id,
                'organization' => $membership->organization->name,
                'type' => $membership->organization->type->label(),
                'active' => $membership->organization->isActive(),
                'show_on_org_page' => $membership->show_on_org_page,
                'catalog_enabled' => $membership->catalog_enabled,
                'joined_at' => $membership->joined_at?->toIso8601String(),
                'letterhead' => $membership->organization->letterhead() !== null,
                'letterhead_chambers' => $membership->letterhead_chambers ?? [],
            ])->values()->all(),
            'chambers' => Chamber::query()->where('doctor_id', $scope->doctorId)->orderBy('position')->get(['id', 'name'])
                ->map(fn (Chamber $chamber): array => ['id' => $chamber->id, 'name' => $chamber->name])->all(),
            'consent' => __('organizations::messages.consent'),
        ]);
    }

    public function accept(Request $request, int $id, DoctorScope $scope): RedirectResponse
    {
        $data = $request->validate([
            'show_on_org_page' => ['required', 'boolean'],
            'catalog_enabled' => ['required', 'boolean'],
            'consent' => ['accepted'],
        ]);

        $membership = $this->invitations->accept($this->doctor($scope), $id, (bool) $data['show_on_org_page'], (bool) $data['catalog_enabled']);

        return back()->with('success', __('organizations::messages.invite_accepted', ['name' => $membership->organization->name]));
    }

    public function decline(int $id, DoctorScope $scope): RedirectResponse
    {
        $this->invitations->decline($this->doctor($scope), $id);

        return back()->with('success', __('organizations::messages.invite_declined'));
    }

    public function preferences(Request $request, int $organizationId, DoctorScope $scope): RedirectResponse
    {
        $data = $request->validate([
            'show_on_org_page' => ['required', 'boolean'],
            'catalog_enabled' => ['required', 'boolean'],
        ]);

        $this->memberships->preferences($this->doctor($scope), $organizationId, (bool) $data['show_on_org_page'], (bool) $data['catalog_enabled']);

        return back()->with('success', __('organizations::messages.preferences_saved'));
    }

    public function letterhead(Request $request, int $organizationId, DoctorScope $scope): RedirectResponse
    {
        $data = $request->validate(['chamber_ids' => ['present', 'array', 'max:50'], 'chamber_ids.*' => ['integer']]);

        $this->memberships->letterheadChambers($this->doctor($scope), $organizationId, array_map('intval', $data['chamber_ids']));

        return back()->with('success', __('organizations::messages.preferences_saved'));
    }

    public function leave(int $organizationId, DoctorScope $scope): RedirectResponse
    {
        $membership = $this->memberships->leave($this->doctor($scope), $organizationId);

        return back()->with('success', __('organizations::messages.left', ['name' => $membership->organization->name]));
    }

    private function doctor(DoctorScope $scope): Doctor
    {
        return Doctor::query()->findOrFail($scope->doctorId);
    }
}
