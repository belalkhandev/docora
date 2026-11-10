<?php

declare(strict_types=1);

namespace App\Modules\Appointments\Data;

use Spatie\LaravelData\Data;

final class AvailabilityData extends Data
{
    public function __construct(
        public string $date,
        public int $taken,
        public int $limit,
        public bool $full,
        public array $sessions = [],
    ) {}
}
