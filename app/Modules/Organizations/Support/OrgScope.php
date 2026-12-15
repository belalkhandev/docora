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
    ) {}

    public function organizationId(): int
    {
        return $this->organization->id;
    }

    public function can(OrgPermission $permission): bool
    {
        return $this->role->can($permission);
    }
}
