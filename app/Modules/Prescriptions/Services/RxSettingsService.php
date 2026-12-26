<?php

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
        return $this->saveAll($scope, [$part => $value])->only(['layout', 'print', 'presets']);
    }

    /** @param  array{layout?: array, print?: array, presets?: array}  $parts */
    public function saveAll(DoctorScope $scope, array $parts): RxSetting
    {
        if (isset($parts['print'])) {
            foreach (['headerCells', 'footerCells'] as $key) {
                $parts['print'][$key] = array_map($this->cleanCell(...), $parts['print'][$key] ?? []);
            }
        }

        $record = $this->record($scope);
        $record->update($parts);

        return $record;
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
