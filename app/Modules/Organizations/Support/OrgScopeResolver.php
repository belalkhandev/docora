<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Support;

use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Organizations\Models\OrganizationMember;

final class OrgScopeResolver
{
    public const string SESSION_KEY = 'org.current';

    public function resolve(?User $user): ?OrgScope
    {
        if ($user === null || ! $user->hasRole(UserRole::Organization)) {
            return null;
        }

        $selected = session(self::SESSION_KEY);

        $member = OrganizationMember::query()
            ->with('organization')
            ->where('user_id', $user->id)
            ->when($selected, fn ($query, $id) => $query->orderByRaw('organization_id = ? DESC', [(int) $id]))
            ->oldest('id')
            ->first();

        return $member ? new OrgScope($member->organization, $member->role, $user->id, $member->permissions) : null;
    }
}
