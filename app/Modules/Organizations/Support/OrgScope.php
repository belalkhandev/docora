<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Support;

use App\Modules\Organizations\Enums\OrgPermission;
use App\Modules\Organizations\Enums\OrgRole;
use App\Modules\Organizations\Models\Organization;

final readonly class OrgScope
{
    public function __construct(
        public Organization $organization,
        public OrgRole $role,
        public int $userId,
        public ?array $customPermissions = null,
    ) {}

    public function organizationId(): int
    {
        return $this->organization->id;
    }

    public function can(OrgPermission $permission): bool
    {
        return in_array($permission, $this->permissions(), true);
    }

    /** @return list<OrgPermission> */
    public function permissions(): array
    {
        return $this->role->effectivePermissions($this->customPermissions);
    }
}
