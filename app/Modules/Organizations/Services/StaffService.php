<?php

namespace App\Modules\Organizations\Services;

use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Auth\Support\PhoneNumber;
use App\Modules\Organizations\Enums\OrgPermission;
use App\Modules\Organizations\Enums\OrgRole;
use App\Modules\Organizations\Models\OrganizationMember;
use App\Modules\Organizations\Support\OrgScope;
use App\Modules\Sms\Enums\SmsKind;
use App\Modules\Sms\Services\SmsService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final readonly class StaffService
{
    public function __construct(private OrgActivityLogger $activity, private SmsService $sms) {}

    /** @return Collection<int, OrganizationMember> */
    public function list(OrgScope $scope): Collection
    {
        return OrganizationMember::query()
            ->with('user:id,name,email,phone')
            ->where('organization_id', $scope->organizationId())
            ->oldest('id')
            ->get();
    }

    /**
     * What the staff screen of the website and the app shows.
     *
     * @return array<string, mixed>
     */
    public function screen(OrgScope $scope): array
    {
        return [
            'staff' => $this->list($scope)->map(fn (OrganizationMember $member): array => [
                'id' => $member->id,
                'name' => $member->user->name,
                'email' => $member->user->email,
                'phone' => $member->user->phone,
                'role' => $member->role->value,
                'permissions' => array_column($member->effectivePermissions(), 'value'),
                'is_you' => $member->user_id === $scope->userId,
            ])->values()->all(),
            'roles' => array_map(fn (OrgRole $role): array => [
                'value' => $role->value,
                'label' => $role->label(),
                'fixed' => $role->hasFixedPermissions(),
                'permissions' => array_column($role->permissions(), 'value'),
            ], OrgRole::cases()),
            'permissions' => collect(OrgPermission::cases())
                ->filter(fn (OrgPermission $permission): bool => $permission->capability() === null || $scope->organization->type->can($permission->capability()))
                ->map(fn (OrgPermission $permission): array => ['value' => $permission->value, 'label' => $permission->label(), 'grantable' => $scope->can($permission)])
                ->values()->all(),
            'isOwner' => $scope->role === OrgRole::Owner,
        ];
    }

    /**
     * Add a staff member. An existing organization login is attached; otherwise a login is created and its password sent by SMS.
     */
    public function add(OrgScope $scope, string $name, string $email, string $phone, OrgRole $role, ?array $permissions = null): OrganizationMember
    {
        $permissions = $this->customPermissions($role, $permissions);
        $this->guardRole($scope, $role);
        $this->guardGrant($scope, $role->effectivePermissions($permissions));

        return DB::transaction(function () use ($scope, $name, $email, $phone, $role, $permissions): OrganizationMember {
            $user = User::query()->where('email', $email)->orWhereIn('phone', PhoneNumber::variants($phone))->first();
            $password = null;

            if ($user !== null && ! $user->hasRole(UserRole::Organization)) {
                throw ValidationException::withMessages(['email' => __('organizations::messages.staff_other_account')]);
            }

            if ($user !== null && OrganizationMember::query()->where('organization_id', $scope->organizationId())->where('user_id', $user->id)->exists()) {
                throw ValidationException::withMessages(['email' => __('organizations::messages.staff_exists')]);
            }

            if ($user === null) {
                $password = Str::password(10, symbols: false);
                $user = User::query()->create(['name' => $name, 'email' => $email, 'phone' => $phone, 'password' => $password, 'role' => UserRole::Organization]);
            }

            $member = OrganizationMember::query()->create(['organization_id' => $scope->organizationId(), 'user_id' => $user->id, 'role' => $role, 'permissions' => $permissions]);

            $this->activity->log($scope->organizationId(), $scope->userId, 'staff.added', $member, ['user_id' => $user->id, 'role' => $role->value]);

            if ($password !== null) {
                $this->sms->queue($phone, SmsKind::Invitation, __('organizations::messages.sms_staff', [
                    'name' => $scope->organization->name,
                    'url' => url('/login'),
                    'email' => $email,
                    'password' => $password,
                ], 'en'));
            }

            return $member;
        });
    }

    /** @param  list<string>|null  $permissions  null keeps to what the role allows */
    public function update(OrgScope $scope, int $memberId, OrgRole $role, ?array $permissions = null): OrganizationMember
    {
        $permissions = $this->customPermissions($role, $permissions);

        return DB::transaction(function () use ($scope, $memberId, $role, $permissions): OrganizationMember {
            $member = $this->member($scope, $memberId);
            $this->guardRole($scope, $member->role);
            $this->guardRole($scope, $role);
            $this->guardGrant($scope, $member->effectivePermissions());
            $this->guardGrant($scope, $role->effectivePermissions($permissions));

            if ($member->role === OrgRole::Owner && $role !== OrgRole::Owner) {
                $this->guardLastOwner($scope);
            }

            $from = $member->role;
            $member->update(['role' => $role, 'permissions' => $permissions]);
            $this->activity->log($scope->organizationId(), $scope->userId, 'staff.role', $member, ['from' => $from->value, 'to' => $role->value, 'permissions' => $permissions]);

            return $member;
        });
    }

    public function remove(OrgScope $scope, int $memberId): void
    {
        DB::transaction(function () use ($scope, $memberId): void {
            $member = $this->member($scope, $memberId);
            $this->guardRole($scope, $member->role);
            $this->guardGrant($scope, $member->effectivePermissions());

            if ($member->role === OrgRole::Owner) {
                $this->guardLastOwner($scope);
            }

            $member->delete();
            $this->activity->log($scope->organizationId(), $scope->userId, 'staff.removed', null, ['user_id' => $member->user_id, 'role' => $member->role->value]);
        });
    }

    private function member(OrgScope $scope, int $memberId): OrganizationMember
    {
        return OrganizationMember::query()->where('organization_id', $scope->organizationId())->lockForUpdate()->findOrFail($memberId);
    }

    /** Admins manage staff but not owners. */
    private function guardRole(OrgScope $scope, OrgRole $role): void
    {
        if ($role === OrgRole::Owner && $scope->role !== OrgRole::Owner) {
            throw ValidationException::withMessages(['role' => __('organizations::messages.owner_only')]);
        }
    }

    /**
     * Nobody can hand out, or take over a member who holds, a permission they do not have themselves.
     *
     * @param  list<OrgPermission>  $permissions
     */
    private function guardGrant(OrgScope $scope, array $permissions): void
    {
        foreach ($permissions as $permission) {
            if (! $scope->can($permission)) {
                throw ValidationException::withMessages(['role' => __('organizations::messages.beyond_your_access')]);
            }
        }
    }

    /**
     * @param  list<string>|null  $permissions
     * @return list<string>|null
     */
    private function customPermissions(OrgRole $role, ?array $permissions): ?array
    {
        if ($permissions === null || $role->hasFixedPermissions()) {
            return null;
        }

        $chosen = array_column($role->effectivePermissions($permissions), 'value');
        $defaults = array_column($role->permissions(), 'value');

        return array_diff($chosen, $defaults) === [] && array_diff($defaults, $chosen) === [] ? null : $chosen;
    }

    private function guardLastOwner(OrgScope $scope): void
    {
        $owners = OrganizationMember::query()->where('organization_id', $scope->organizationId())->where('role', OrgRole::Owner->value)->lockForUpdate()->count();

        if ($owners <= 1) {
            throw ValidationException::withMessages(['role' => __('organizations::messages.last_owner')]);
        }
    }
}
