<?php

declare(strict_types=1);

use App\Modules\Catalog\Actions\RefreshCatalogCountsAction;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Catalog\Models\Specialty;
use App\Modules\Doctors\Enums\DoctorStatus;
use App\Modules\Doctors\Models\Doctor;

beforeEach(fn () => $this->seed(CatalogSeeder::class));

it('keeps the main specialty as the primary row in doctor_specialty', function (): void {
    [$first, $second] = Specialty::query()->limit(2)->get()->all();
    $doctor = Doctor::factory()->create(['specialty_id' => $first->id]);

    expect($doctor->specialties->pluck('id')->all())->toBe([$first->id])
        ->and((bool) $doctor->specialties->first()->pivot->is_primary)->toBeTrue();

    $doctor->update(['specialty_id' => $second->id]);

    $rows = $doctor->refresh()->specialties->keyBy('id');
    expect($rows)->toHaveCount(2)
        ->and((bool) $rows[$second->id]->pivot->is_primary)->toBeTrue()
        ->and((bool) $rows[$first->id]->pivot->is_primary)->toBeFalse();
});

it('finds and counts a doctor under every specialty they hold', function (): void {
    [$first, $second] = Specialty::query()->limit(2)->get()->all();
    $doctor = Doctor::factory()->create(['specialty_id' => $first->id, 'status' => DoctorStatus::Published]);
    $doctor->specialties()->attach($second->id, ['position' => 1]);

    app(RefreshCatalogCountsAction::class)->handle();

    expect($second->refresh()->doctors_count)->toBe(1)->and($first->refresh()->doctors_count)->toBe(1);

    $this->getJson("/api/v1/doctors?specialty={$second->slug}")->assertOk()->assertJsonFragment(['slug' => $doctor->slug]);
});
