<?php

declare(strict_types=1);

namespace App\Modules\Doctors\Support;

final readonly class DoctorScope
{
    public function __construct(
        public int $doctorId,
        public ?array $chamberIds = null,
    ) {}

    public function allows(int $chamberId): bool
    {
        return $this->chamberIds === null || in_array($chamberId, $this->chamberIds, true);
    }
}
