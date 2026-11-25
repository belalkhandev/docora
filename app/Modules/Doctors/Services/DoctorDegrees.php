<?php

declare(strict_types=1);

namespace App\Modules\Doctors\Services;

use App\Modules\Doctors\Models\Degree;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Doctors\Support\DegreeList;

final class DoctorDegrees
{
    /** Matches each degree in the doctor's degrees text to the master list, adding any new one, and links them in order. */
    public function sync(Doctor $doctor): void
    {
        $known = Degree::query()->pluck('id', 'name')->mapWithKeys(fn (int $id, string $name): array => [mb_strtolower($name) => $id])->all();
        $links = [];

        foreach (DegreeList::split((string) $doctor->degrees) as $position => $name) {
            $key = mb_strtolower($name);
            $known[$key] ??= Degree::query()->create(['name' => $name])->id;
            $links[$known[$key]] = ['position' => $position];
        }

        $doctor->degreeList()->sync($links);
    }
}
