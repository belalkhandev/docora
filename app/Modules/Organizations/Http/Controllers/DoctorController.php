<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Http\Controllers;

use App\Modules\Catalog\Services\CatalogService;
use App\Modules\Doctors\Data\RegisterDoctorData;
use App\Modules\Organizations\Data\NewDoctorData;
use App\Modules\Organizations\Enums\InvitationStatus;
use App\Modules\Organizations\Enums\OrgCapability;
use App\Modules\Organizations\Enums\OrgPermission;
use App\Modules\Organizations\Models\OrganizationDoctor;
use App\Modules\Organizations\Models\OrganizationInvitation;
use App\Modules\Organizations\Models\OrganizationSubscription;
use App\Modules\Organizations\Services\InvitationService;
use App\Modules\Organizations\Services\ManagedChambers;
use App\Modules\Organizations\Services\MembershipService;
use App\Modules\Organizations\Services\OrgBillingService;
use App\Modules\Organizations\Services\OrgDoctorService;
use App\Modules\Organizations\Support\OrgScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Inertia\Inertia;
use Inertia\Response;

final class DoctorController extends Controller
{
    public function __construct(
        private readonly InvitationService $invitations,
        private readonly MembershipService $memberships,
        private readonly OrgBillingService $seats,
        private readonly ManagedChambers $chambers,
    ) {}

    public function index(OrgScope $scope, CatalogService $catalog): Response
    {
        return Inertia::render('Org/Doctors/Index', [
            'doctors' => $this->memberships->forOrganization($scope)->map($this->row(...))->values()->all(),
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
            'canAssignSeats' => $scope->can(OrgPermission::SeatsManage) && $scope->organization->type->can(OrgCapability::Seats),
            'subscriptions' => $this->seats->subscriptions($scope->organizationId())
                ->filter(fn (OrganizationSubscription $subscription): bool => $subscription->isRunning())
                ->map(fn (OrganizationSubscription $subscription): array => BillingController::subscription($subscription))
                ->values()->all(),
            'canInvite' => $scope->organization->isActive(),
            'hasAppointments' => $scope->organization->type->can(OrgCapability::Appointments),
            'titles' => RegisterDoctorData::TITLES,
            'specialties' => $scope->can(OrgPermission::DoctorsManage) ? $catalog->specialties() : [],
        ]);
    }

    public function store(NewDoctorData $data, OrgScope $scope, OrgDoctorService $doctors): RedirectResponse
    {
        $doctors->add($scope, $data);

        return back()->with('success', __('organizations::messages.doctor_added'));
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

    public function seat(Request $request, int $id, OrgScope $scope): RedirectResponse
    {
        $data = $request->validate(['subscription_id' => ['nullable', 'integer']]);
        $this->seats->assign($scope, $id, isset($data['subscription_id']) ? (int) $data['subscription_id'] : null);

        return back()->with('success', isset($data['subscription_id']) ? 'Seat assigned.' : 'Seat freed.');
    }

    public function remove(int $id, OrgScope $scope): RedirectResponse
    {
        $this->memberships->remove($scope, $id);

        return back()->with('success', __('organizations::messages.doctor_removed'));
    }

    /** @return array<string, mixed> */
    private function row(OrganizationDoctor $membership): array
    {
        $doctor = $membership->doctor;

        return [
            'id' => $membership->id,
            'doctor_id' => $membership->doctor_id,
            'name' => $doctor->fullName(),
            'first_name' => $doctor->first_name,
            'last_name' => $doctor->last_name,
            'photo' => $doctor->profile_photo_url,
            'specialty' => $doctor->specialtyNames(),
            'registration_number' => $doctor->registration_number,
            'phone' => $doctor->phone,
            'profile_status' => $doctor->status->value,
            'show_on_org_page' => $membership->show_on_org_page,
            'catalog_enabled' => $membership->catalog_enabled,
            'appointments_enabled' => $membership->appointments_enabled,
            'appointments_blocker' => $this->chambers->blocker($membership),
            'joined_at' => $membership->joined_at?->toIso8601String(),
            'subscription_id' => $membership->subscription_id,
        ];
    }
}
