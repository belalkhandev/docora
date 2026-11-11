<?php

declare(strict_types=1);

namespace App\Modules\Doctors\Actions;

use App\Modules\Doctors\Models\Doctor;

final class SyncDoctorIndexAction
{
    public function handle(Doctor $doctor): void
    {
        $doctor->load(['specialty', 'activeChambers.area.city', 'translations']);
        $chambers = $doctor->activeChambers;

        $parts = [
            $doctor->first_name,
            $doctor->last_name,
            $doctor->specialty->name,
            $doctor->specialty->name_bn,
            $doctor->degrees,
            $doctor->headline,
            ...$doctor->services,
            ...$doctor->translations->flatMap(fn ($translation): array => [
                $translation->full_name,
                $translation->headline,
                ...($translation->services ?? []),
            ])->all(),
            ...$chambers->flatMap(fn ($chamber): array => [
                $chamber->name,
                $chamber->area->name,
                $chamber->area->name_bn,
                $chamber->area->city->name,
                $chamber->area->city->name_bn,
            ])->all(),
        ];

        $doctor->forceFill([
            'search_text' => implode(' ', array_unique(array_filter($parts))),
            'min_fee' => $chambers->min('fee'),
        ])->saveQuietly();
    }
}
