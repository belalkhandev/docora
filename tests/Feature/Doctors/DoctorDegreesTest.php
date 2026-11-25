<?php

declare(strict_types=1);

use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Doctors\Models\Degree;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Doctors\Support\DegreeList;

beforeEach(fn () => $this->seed(CatalogSeeder::class));

it('splits degrees on commas outside brackets and drops repeats', function (): void {
    expect(DegreeList::split('MBBS, FCPS (Obs & Gynae),  mbbs ,MD (Cardiology, Adult)'))->toBe(['MBBS', 'FCPS (Obs & Gynae)', 'MD (Cardiology, Adult)']);
});

it('links a doctor to the master degrees in order and keeps them in step when the text changes', function (): void {
    $doctor = Doctor::factory()->create(['degrees' => 'MBBS, FCPS (Medicine), Brand New Fellowship']);

    expect($doctor->degreeList->pluck('name')->all())->toBe(['MBBS', 'FCPS (Medicine)', 'Brand New Fellowship'])
        ->and(Degree::query()->where('name', 'MBBS')->count())->toBe(1);

    $doctor->update(['degrees' => 'MBBS, DCH']);

    expect($doctor->refresh()->degreeList->pluck('name')->all())->toBe(['MBBS', 'DCH']);
});
