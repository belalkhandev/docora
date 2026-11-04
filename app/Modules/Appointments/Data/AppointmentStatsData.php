<?php

declare(strict_types=1);

namespace App\Modules\Appointments\Data;

use Spatie\LaravelData\Data;

final class AppointmentStatsData extends Data
{
    public function __construct(
        public int $today,
        public int $pending,
        public int $upcoming,
        public int $completed,
    ) {}
}
