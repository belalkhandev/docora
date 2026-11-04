<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Services;

use App\Modules\Doctors\Support\DoctorScope;
use App\Modules\Prescriptions\Models\RxSetting;
use App\Modules\Prescriptions\Support\RxDefaults;

final class RxSettingsService
{
    public function get(DoctorScope $scope): array
    {
        return $this->record($scope)->only(['layout', 'print', 'presets']);
    }

    public function save(DoctorScope $scope, string $part, array $value): array
    {
        $record = $this->record($scope);
        $record->update([$part => $value]);

        return $record->only(['layout', 'print', 'presets']);
    }

    private function record(DoctorScope $scope): RxSetting
    {
        return RxSetting::query()->firstOrCreate(['doctor_id' => $scope->doctorId], RxDefaults::settings());
    }
}
