<?php

declare(strict_types=1);

namespace App\Modules\Doctors\Services;

use App\Modules\Doctors\Data\DoctorSettingsData;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Doctors\Support\NotificationSettings;

final class DoctorSettingsService
{
    public function show(int $doctorId): array
    {
        $doctor = Doctor::query()->select(['id', 'slug', 'status', 'accepts_appointments', 'notification_settings'])->findOrFail($doctorId);

        return [
            'accepts_appointments' => (bool) ($doctor->accepts_appointments ?? true),
            'slug' => $doctor->slug,
            'status' => $doctor->status,
            'notifications' => NotificationSettings::from($doctor->notification_settings)->toArray(),
        ];
    }

    public function update(int $doctorId, DoctorSettingsData $data): array
    {
        $doctor = Doctor::query()->whereKey($doctorId)->firstOrFail();

        $doctor->update([
            'accepts_appointments' => $data->accepts_appointments,
            'notification_settings' => NotificationSettings::from([...($doctor->notification_settings ?? []), ...$data->notifications()])->toArray(),
        ]);

        return $this->show($doctorId);
    }
}
