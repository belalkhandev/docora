<?php

declare(strict_types=1);

namespace App\Modules\Doctors\Services;

use App\Modules\Doctors\Data\DoctorSettingsData;
use App\Modules\Doctors\Models\Doctor;

final class DoctorSettingsService
{
    public function show(int $doctorId): array
    {
        $doctor = Doctor::query()->select(['id', 'slug', 'status', 'accepts_appointments'])->findOrFail($doctorId);

        return [
            'accepts_appointments' => (bool) ($doctor->accepts_appointments ?? true),
            'slug' => $doctor->slug,
            'status' => $doctor->status,
        ];
    }

    public function update(int $doctorId, DoctorSettingsData $data): array
    {
        Doctor::query()->whereKey($doctorId)->firstOrFail()->update(['accepts_appointments' => $data->accepts_appointments]);

        return $this->show($doctorId);
    }
}
