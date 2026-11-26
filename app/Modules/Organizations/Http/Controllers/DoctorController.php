<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Http\Controllers;

use App\Modules\Organizations\Enums\InvitationStatus;
use App\Modules\Organizations\Enums\OrgPermission;
use App\Modules\Organizations\Models\OrganizationDoctor;
use App\Modules\Organizations\Models\OrganizationInvitation;
use App\Modules\Organizations\Services\InvitationService;
use App\Modules\Organizations\Services\MembershipService;
use App\Modules\Organizations\Support\OrgScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Inertia\Inertia;
use Inertia\Response;

final class DoctorController extends Controller
{
    public function __construct(private readonly InvitationService $invitations, private readonly MembershipService $memberships) {}

    public function index(OrgScope $scope): Response
    {
        return Inertia::render('Org/Doctors/Index', [
            'doctors' => $this->memberships->forOrganization($scope)->map(fn (OrganizationDoctor $membership): array => [
                'id' => $membership->id,
                'doctor_id' => $membership->doctor_id,
                'name' => $membership->doctor->fullName(),
                'first_name' => $membership->doctor->first_name,
                'last_name' => $membership->doctor->last_name,
                'photo' => $membership->doctor->profile_photo_url,
                'specialty' => $membership->doctor->specialty?->name,
                'registration_number' => $membership->doctor->registration_number,
                'phone' => $membership->doctor->phone,
                'profile_status' => $membership->doctor->status->value,
                'show_on_org_page' => $membership->show_on_org_page,
                'catalog_enabled' => $membership->catalog_enabled,
                'joined_at' => $membership->joined_at?->toIso8601String(),
            ])->values()->all(),
            'invitations' => $scope->organization->invitations()
                ->with('doctor:id,title,first_name,last_name')
                ->where('status', InvitationStatus::Pending->value)
                ->latest('id')
                ->get()
                ->map(fn (OrganizationInvitation $invitation): array => [
                    'id' => $invitation->id,
                    'phone' => $invitation->phone,
                    'doctor' => $invitation->doctor?->fullName(),
                    'expires_at' => $invitation->expires_at->toIso8601String(),
                    'expired' => ! $invitation->isOpen(),
                    'sent_at' => $invitation->updated_at?->toIso8601String(),
                ])->values()->all(),
            'canManage' => $scope->can(OrgPermission::DoctorsManage),
            'canInvite' => $scope->organization->isActive(),
        ]);
    }

    public function invite(Request $request, OrgScope $scope): RedirectResponse
    {
        $data = $request->validate([
            'by' => ['required', 'in:phone,bmdc'],
            'value' => ['required', 'string', 'max:30'],
        ]);

        $this->invitations->invite($scope, $data['by'], $data['value']);

        return back()->with('success', __('organizations::messages.invite_sent'));
    }

    public function resend(int $id, OrgScope $scope): RedirectResponse
    {
        $this->invitations->resend($scope, $id);

        return back()->with('success', __('organizations::messages.invite_resent'));
    }

    public function cancel(int $id, OrgScope $scope): RedirectResponse
    {
        $this->invitations->cancel($scope, $id);

        return back()->with('success', __('organizations::messages.invite_cancelled'));
    }

    public function remove(int $id, OrgScope $scope): RedirectResponse
    {
        $this->memberships->remove($scope, $id);

        return back()->with('success', __('organizations::messages.doctor_removed'));
    }
}
