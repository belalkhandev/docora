<?php

declare(strict_types=1);

use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Prescriptions\Models\Drug;
use App\Modules\Prescriptions\Models\Patient;
use App\Modules\Prescriptions\Models\Prescription;
use App\Modules\Prescriptions\Services\DrugService;
use Illuminate\Support\Str;

function suggestionDoctor(): array
{
    $user = User::factory()->create();
    $doctor = Doctor::factory()->create(['user_id' => $user->id]);
    Chamber::factory()->create(['doctor_id' => $doctor->id]);

    return [$user, $doctor];
}

function suggestionPrescription(Doctor $doctor, array $medicines): Prescription
{
    $patient = Patient::query()->create(['doctor_id' => $doctor->id, 'code' => 'PT-'.Str::random(6), 'name' => 'Rahela Khatun', 'gender' => 'female']);

    return Prescription::query()->create([
        'doctor_id' => $doctor->id,
        'patient_id' => $patient->id,
        'status' => 'finalized',
        'date' => '2026-11-01',
        'content' => ['medicines' => $medicines],
    ]);
}

function suggestionMedicine(string $frequency, string $instruction = 'After meal', string $duration = '5 days', string $name = 'Tab. Napa 500 mg'): array
{
    return [
        'name' => $name,
        'generic' => 'Paracetamol',
        'steps' => [['frequency' => $frequency, 'instruction' => $instruction, 'duration' => $duration]],
    ];
}

beforeEach(function (): void {
    $this->seed([CatalogSeeder::class]);

    Drug::query()->create(['brand' => 'Napa', 'generic' => 'Paracetamol', 'form' => 'Tab.', 'strength' => '500 mg', 'classes' => ['Analgesic']]);
    Drug::query()->create(['brand' => 'Lipitor', 'generic' => 'Atorvastatin', 'form' => 'Tab.', 'strength' => '10 mg', 'classes' => ['Statin']]);
});

it('suggests the most used first step combination', function (): void {
    [$user, $doctor] = suggestionDoctor();
    $this->actingAs($user);

    suggestionPrescription($doctor, [suggestionMedicine('1+0+1')]);
    suggestionPrescription($doctor, [suggestionMedicine('1+1+1')]);
    suggestionPrescription($doctor, [suggestionMedicine('1+0+1')]);
    suggestionPrescription($doctor, [suggestionMedicine('1+1+1')]);
    suggestionPrescription($doctor, [suggestionMedicine('1+0+1')]);
    suggestionPrescription($doctor, [suggestionMedicine('0+0+1')]);

    $this->getJson('/dashboard/rx-api/drugs?q=napa')
        ->assertOk()
        ->assertJsonPath('data.0.brand', 'Napa')
        ->assertJsonPath('data.0.suggestion', ['frequency' => '1+0+1', 'instruction' => 'After meal', 'duration' => '5 days']);
});

it('gives ties to the most recently used combination', function (): void {
    [$user, $doctor] = suggestionDoctor();
    $this->actingAs($user);

    suggestionPrescription($doctor, [suggestionMedicine('1+0+1', 'Before meal', '3 days')]);
    suggestionPrescription($doctor, [suggestionMedicine('1+1+1', 'After meal', '7 days')]);

    $this->getJson('/dashboard/rx-api/drugs?q=napa')
        ->assertOk()
        ->assertJsonPath('data.0.suggestion', ['frequency' => '1+1+1', 'instruction' => 'After meal', 'duration' => '7 days']);
});

it('returns a null suggestion when the doctor never used the medicine', function (): void {
    [$user, $doctor] = suggestionDoctor();
    $this->actingAs($user);

    suggestionPrescription($doctor, [suggestionMedicine('1+0+1')]);

    $response = $this->getJson('/dashboard/rx-api/drugs?q=lipitor')->assertOk();

    expect($response->json('data.0.brand'))->toBe('Lipitor')
        ->and($response->json('data.0'))->toHaveKey('suggestion')
        ->and($response->json('data.0.suggestion'))->toBeNull();
});

it('does not leak another doctors usage', function (): void {
    [$user] = suggestionDoctor();
    [, $other] = suggestionDoctor();
    $this->actingAs($user);

    suggestionPrescription($other, [suggestionMedicine('1+1+1')]);
    suggestionPrescription($other, [suggestionMedicine('1+1+1')]);

    $this->getJson('/dashboard/rx-api/drugs?q=napa')
        ->assertOk()
        ->assertJsonPath('data.0.brand', 'Napa')
        ->assertJsonPath('data.0.suggestion', null);
});

it('keeps the result shape without a doctor id', function (): void {
    [, $doctor] = suggestionDoctor();
    suggestionPrescription($doctor, [suggestionMedicine('1+0+1')]);

    $results = app(DrugService::class)->search('napa');

    expect($results)->toHaveCount(1)
        ->and(array_keys($results[0]))->toBe(['brand', 'generic', 'form', 'strength', 'classes']);
});

it('matches names ignoring case and spacing and only reads the first step', function (): void {
    [$user, $doctor] = suggestionDoctor();
    $this->actingAs($user);

    suggestionPrescription($doctor, [
        [...suggestionMedicine('1+0+1', name: '  tab. NAPA 500 MG '), 'steps' => [
            ['frequency' => '', 'instruction' => 'Ignored', 'duration' => '1 day'],
            ['frequency' => '0+0+1', 'instruction' => 'Ignored', 'duration' => '1 day'],
        ]],
        suggestionMedicine('1+0+1', name: '  tab. NAPA 500 MG '),
    ]);

    $this->getJson('/dashboard/rx-api/drugs?q=napa')
        ->assertOk()
        ->assertJsonPath('data.0.suggestion', ['frequency' => '1+0+1', 'instruction' => 'After meal', 'duration' => '5 days']);
});
