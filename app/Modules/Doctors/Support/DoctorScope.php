<?php

declare(strict_types=1);

namespace App\Modules\Doctors\Support;

use App\Modules\Assistants\Enums\AssistantPermission;

final readonly class DoctorScope
{
    public function __construct(
        public int $doctorId,
        public ?array $chamberIds = null,
        public ?array $permissions = null,
        public ?int $userId = null,
    ) {}

    public function allows(int $chamberId): bool
    {
        return $this->chamberIds === null || in_array($chamberId, $this->chamberIds, true);
    }

    public function isAssistant(): bool
    {
        return $this->permissions !== null;
    }

    public function can(AssistantPermission ...$permissions): bool
    {
        if ($this->permissions === null) {
            return true;
        }

        foreach ($permissions as $permission) {
            if (in_array($permission->value, $this->permissions, true)) {
                return true;
            }
        }

        return false;
    }
}
