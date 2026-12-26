<?php

namespace App\Modules\Organizations\Services;

use App\Modules\Catalog\Services\CatalogService;
use App\Modules\Doctors\Data\RegisterDoctorData;
use App\Modules\Organizations\Enums\InvitationStatus;
use App\Modules\Organizations\Enums\OrgCapability;
use App\Modules\Organizations\Enums\OrgPermission;
use App\Modules\Organizations\Models\OrganizationDoctor;
use App\Modules\Organizations\Models\OrganizationInvitation;
use App\Modules\Organizations\Models\OrganizationSubscription;
use App\Modules\Organizations\Support\OrgScope;

/** What the doctor list of the website and the app shows. */
final readonly class OrgDoctorScreens
{
    public function __construct(private MembershipService $memberships, private OrgBillingService $seats, private ManagedChambers $chambers, private CatalogService $catalog) {}

    /** @return array<string, mixed> */
    public function index(OrgScope $scope): array
    {
        return [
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
                ->map(fn (OrganizationSubscription $subscription): array => OrgBillingService::subscriptionRow($subscription))
                ->values()->all(),
            'canInvite' => $scope->organization->isActive(),
            'hasAppointments' => $scope->organization->type->can(OrgCapability::Appointments),
            'titles' => RegisterDoctorData::TITLES,
            'specialties' => $scope->can(OrgPermission::DoctorsManage) ? $this->catalog->specialties() : [],
        ];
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
