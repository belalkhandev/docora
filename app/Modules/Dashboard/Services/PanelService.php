<?php

namespace App\Modules\Dashboard\Services;

use App\Modules\Assistants\Models\Assistant;
use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Billing\Enums\InvoiceStatus;
use App\Modules\Billing\Models\DoctorInvoice;
use App\Modules\Billing\Services\DoctorAccess;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Organizations\Enums\OrgPermission;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationMember;
use App\Modules\Organizations\Services\InvitationService;
use App\Modules\Organizations\Services\LabOrderService;
use App\Modules\Organizations\Services\ManagedChambers;
use App\Modules\Organizations\Services\OrganizationDirectory;
use App\Modules\Organizations\Services\OrgBillingService;
use App\Modules\Organizations\Support\OrgScopeResolver;
use App\Modules\Sms\Models\SmsPurchase;

final class PanelService
{
    public function __construct(
        private readonly DoctorAccess $access,
        private readonly OrgScopeResolver $orgs,
        private readonly OrganizationDirectory $directory,
        private readonly InvitationService $invitations,
        private readonly OrgBillingService $orgBilling,
        private readonly ManagedChambers $managedChambers,
        private readonly LabOrderService $labOrders,
    ) {}

    public function for(?User $user): ?array
    {
        if ($user === null) {
            return null;
        }

        return match ($user->role) {
            UserRole::Doctor => $this->doctorPanel($user),
            UserRole::Assistant => $this->assistantPanel($user),
            UserRole::Admin => ['kind' => 'admin', 'doctor' => null, 'assistant' => null, 'pending' => $this->pending()],
            UserRole::Organization => $this->organizationPanel($user),
            default => null,
        };
    }

    /** @return array{invoices: int, smsPurchases: int, orgInvoices: int} */
    private function pending(): array
    {
        return [
            'invoices' => DoctorInvoice::query()->where('status', InvoiceStatus::Pending->value)->count(),
            'smsPurchases' => SmsPurchase::query()->where('status', 'pending')->count(),
            'orgInvoices' => $this->orgBilling->pendingCount(),
        ];
    }

    private function organizationPanel(User $user): ?array
    {
        $scope = $this->orgs->resolve($user);

        if ($scope === null) {
            return null;
        }

        return [
            'kind' => 'organization',
            'doctor' => null,
            'assistant' => null,
            'organization' => [
                'name' => $scope->organization->name,
                'type' => $scope->organization->type->label(),
                'status' => $scope->organization->status->value,
                'role' => $scope->role->label(),
                'permissions' => array_map(fn (OrgPermission $permission): string => $permission->value, $scope->permissions()),
                'capabilities' => $scope->organization->type->capabilities(),
            ],
            'user' => ['name' => $user->name, 'email' => $user->email],
            'organizations' => Organization::query()
                ->whereIn('id', OrganizationMember::query()->where('user_id', $user->id)->select('organization_id'))
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(fn (Organization $organization): array => ['id' => $organization->id, 'name' => $organization->name, 'current' => $organization->id === $scope->organizationId()])
                ->all(),
        ];
    }

    private function doctorPanel(User $user): ?array
    {
        $doctor = Doctor::query()
            ->with(['specialties:id,name', 'chambers' => fn ($query) => $query->select(['id', 'doctor_id', 'name', 'area_id'])->with('area:id,name')])
            ->where('user_id', $user->id)
            ->first();

        if ($doctor === null) {
            return null;
        }

        $this->invitations->claimFromSession($doctor);

        return [
            'kind' => 'doctor',
            'doctor' => $this->doctor($doctor),
            'assistant' => null,
            'orgInvites' => $this->directory->openInvitationCount($doctor),
            'labReports' => $this->labOrders->doctorCounts($doctor->id),
        ];
    }

    private function assistantPanel(User $user): ?array
    {
        $assistant = Assistant::query()
            ->with(['user:id,name,email', 'doctor.specialties:id,name', 'chambers' => fn ($query) => $query->select(['chambers.id', 'name', 'area_id'])->with('area:id,name')])
            ->where('user_id', $user->id)
            ->first();

        if ($assistant === null) {
            return null;
        }

        return [
            'kind' => 'assistant',
            'doctor' => $this->doctor($assistant->doctor, $assistant->chambers),
            'assistant' => ['name' => $assistant->user->name, 'email' => $assistant->user->email],
        ];
    }

    private function doctor(Doctor $doctor, $chambers = null): array
    {
        return [
            'slug' => $doctor->slug,
            'title' => $doctor->title,
            'fullName' => $doctor->fullName(),
            'firstName' => $doctor->first_name,
            'lastName' => $doctor->last_name,
            'specialty' => $doctor->specialtyNames(),
            'email' => (string) $doctor->email,
            'phone' => (string) $doctor->phone,
            'registrationNumber' => (string) $doctor->registration_number,
            'status' => $doctor->status->value,
            'access' => $this->access->summary($doctor),
            'smsManagedBy' => $this->managedChambers->managerOf($doctor->id)?->name,
            'profilePhotoUrl' => $doctor->profile_photo_url,
            'chambers' => ($chambers ?? $doctor->chambers)->map(fn ($chamber) => [
                'id' => $chamber->id,
                'name' => $chamber->name,
                'area' => (string) $chamber->area?->name,
            ])->values()->all(),
        ];
    }
}
