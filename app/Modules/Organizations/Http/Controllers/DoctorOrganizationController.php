<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Http\Controllers;

use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Doctors\Support\DoctorScope;
use App\Modules\Organizations\Enums\OrgCapability;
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
    private const array APPOINTMENT_RULES = [
        'appointments_enabled' => ['sometimes', 'boolean'],
        'appointment_chambers' => ['sometimes', 'array', 'max:50'],
        'appointment_chambers.*' => ['integer'],
    ];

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
                    'can_take_appointments' => $invitation->organization->type->can(OrgCapability::Appointments),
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
                'can_take_appointments' => $membership->organization->type->can(OrgCapability::Appointments),
                'appointments_enabled' => $membership->appointments_enabled,
                'appointment_chambers' => $membership->appointment_chambers ?? [],
                'letterhead' => $membership->organization->letterhead() !== null,
                'letterhead_chambers' => $membership->letterhead_chambers ?? [],
            ])->values()->all(),
            'chambers' => Chamber::query()->where('doctor_id', $scope->doctorId)->orderBy('position')->get(['id', 'name', 'organization_id'])
                ->map(fn (Chamber $chamber): array => ['id' => $chamber->id, 'name' => $chamber->name, 'organization_id' => $chamber->organization_id])->all(),
            'consent' => __('organizations::messages.consent'),
        ]);
    }

    public function accept(Request $request, int $id, DoctorScope $scope): RedirectResponse
    {
        $data = $request->validate([
            'show_on_org_page' => ['required', 'boolean'],
            'catalog_enabled' => ['required', 'boolean'],
            'consent' => ['accepted'],
            ...self::APPOINTMENT_RULES,
        ]);

        $membership = $this->invitations->accept($this->doctor($scope), $id, (bool) $data['show_on_org_page'], (bool) $data['catalog_enabled'], (bool) ($data['appointments_enabled'] ?? false), $this->chamberIds($data) ?? []);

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
            ...self::APPOINTMENT_RULES,
        ]);

        $this->memberships->preferences($this->doctor($scope), $organizationId, (bool) $data['show_on_org_page'], (bool) $data['catalog_enabled'], isset($data['appointments_enabled']) ? (bool) $data['appointments_enabled'] : null, $this->chamberIds($data));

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

    /**
     * @param  array<string, mixed>  $data
     * @return list<int>|null
     */
    private function chamberIds(array $data): ?array
    {
        return isset($data['appointment_chambers']) ? array_values(array_map('intval', $data['appointment_chambers'])) : null;
    }

    private function doctor(DoctorScope $scope): Doctor
    {
        return Doctor::query()->findOrFail($scope->doctorId);
    }
}
