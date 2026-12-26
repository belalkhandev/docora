<?php

namespace App\Modules\Organizations\Services;

use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Organizations\Enums\OrgPermission;
use App\Modules\Organizations\Models\OrganizationMember;
use App\Modules\Organizations\Support\OrgScope;

/** Where somebody works, and what they may do there. The app builds its screens from this. */
final readonly class OrgMemberships
{
    public function __construct(private ManagedChambers $chambers) {}

    /** @return list<array<string, mixed>> */
    public function of(User $user): array
    {
        if (! $user->hasRole(UserRole::Organization)) {
            return [];
        }

        return OrganizationMember::query()->with('organization')->where('user_id', $user->id)->oldest('id')->get()
            ->map(function (OrganizationMember $member): array {
                $scope = new OrgScope($member->organization, $member->role, $member->user_id, $member->permissions);
                $suspended = $member->organization->isSuspended();

                return [
                    'id' => $member->organization->id,
                    'name' => $member->organization->name,
                    'type' => $member->organization->type->value,
                    'role' => $member->role->value,
                    'suspended' => $suspended,
                    'permissions' => $suspended ? [] : array_values(array_column(array_filter($scope->permissions(), $scope->mayUse(...)), 'value')),
                    'chambers' => $suspended || ! $scope->mayUse(OrgPermission::AppointmentsView) ? [] : $this->chambers->forOrganization($scope)->where('is_active', true)
                        ->map(fn (Chamber $chamber): array => ['id' => $chamber->id, 'name' => $chamber->name, 'doctor_id' => $chamber->doctor_id, 'doctor_name' => $chamber->doctor->fullName()])->values()->all(),
                ];
            })->all();
    }
}
