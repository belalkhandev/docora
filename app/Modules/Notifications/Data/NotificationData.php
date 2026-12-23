<?php

namespace App\Modules\Notifications\Data;

use App\Modules\Appointments\Enums\AppointmentStatus;
use Spatie\LaravelData\Data;

final class NotificationData extends Data
{
    public function __construct(
        public string $id,
        public bool $read,
        public string $patient_name,
        public AppointmentStatus $status,
        public string $chamber_name,
        public ?string $doctor_name,
        public string $date,
        public string $created_at,
        public string $url,
    ) {}
}
