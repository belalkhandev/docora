<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Services;

use App\Modules\Organizations\Models\OrganizationActivity;
use Illuminate\Database\Eloquent\Model;

final class OrgActivityLogger
{
    /** @param array<string, mixed> $meta */
    public function log(int $organizationId, ?int $userId, string $action, ?Model $target = null, array $meta = []): void
    {
        OrganizationActivity::query()->create([
            'organization_id' => $organizationId,
            'user_id' => $userId,
            'action' => $action,
            'target_type' => $target ? class_basename($target) : null,
            'target_id' => $target?->getKey(),
            'meta' => $meta ?: null,
        ]);
    }
}
