<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Services;

use App\Modules\Doctors\Support\DoctorScope;
use App\Modules\Prescriptions\Models\RxSetting;
use App\Modules\Prescriptions\Support\RxDefaults;
use Mews\Purifier\Facades\Purifier;

final class RxSettingsService
{
    public function get(DoctorScope $scope): array
    {
        return $this->record($scope)->only(['layout', 'print', 'presets']);
    }

    public function save(DoctorScope $scope, string $part, array $value): array
    {
        if ($part === 'print') {
            foreach (['headerCells', 'footerCells'] as $key) {
                $value[$key] = array_map($this->cleanCell(...), $value[$key] ?? []);
            }
        }

        $record = $this->record($scope);
        $record->update([$part => $value]);

        return $record->only(['layout', 'print', 'presets']);
    }

    private function cleanCell(array $cell): array
    {
        return blank($cell['html'] ?? null) ? $cell : [...$cell, 'html' => trim((string) Purifier::clean($cell['html'], 'print'))];
    }

    private function record(DoctorScope $scope): RxSetting
    {
        return RxSetting::query()->firstOrCreate(['doctor_id' => $scope->doctorId], RxDefaults::settings());
    }
}
