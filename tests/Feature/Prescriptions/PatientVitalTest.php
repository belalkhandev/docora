<?php

use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Prescriptions\Models\PatientVital;
use App\Modules\Prescriptions\Models\Prescription;
use App\Modules\Prescriptions\Models\PrescriptionVital;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->seed([CatalogSeeder::class]);
    $this->user = User::factory()->create();
    $this->doctor = Doctor::factory()->create(['user_id' => $this->user->id]);
    $this->patient = $this->actingAs($this->user)
        ->postJson('/dashboard/rx-api/patients', ['name' => 'Rahela Khatun', 'gender' => 'female', 'phone' => '01711223344', 'weight' => '50', 'height' => '150'])
        ->assertCreated()
        ->json('data');
    $this->url = "/dashboard/rx-api/patients/{$this->patient['id']}/vitals";
});

it('saves vital signs and makes a new weight and height the current ones', function (): void {
    $this->postJson($this->url, ['bp' => '120/80', 'pulse' => '72', 'temperature' => '37.5', 'temperature_unit' => 'c', 'weight' => '132.28', 'weight_unit' => 'lb', 'height' => '62', 'height_unit' => 'in'])
        ->assertCreated()
        ->assertJsonPath('data.vitals.bp', '120/80')
        ->assertJsonPath('data.vitals.pulse', '72')
        ->assertJsonPath('data.vitals.temperature', '37.5')
        ->assertJsonPath('data.vitals.temperature_unit', 'c')
        ->assertJsonPath('data.vitals.weight', '132.28')
        ->assertJsonPath('data.vitals.spo2', '');

    expect(PatientVital::query()->sole()->recorded_by_user_id)->toBe($this->user->id);
    $this->getJson("/dashboard/rx-api/patients/{$this->patient['id']}")->assertJsonPath('data.patient.weight', '60')->assertJsonPath('data.patient.height', '157.5');

    $this->postJson($this->url, ['pulse' => '80', 'weight' => ''])->assertCreated();
    $this->getJson("/dashboard/rx-api/patients/{$this->patient['id']}")->assertJsonPath('data.patient.weight', '60');
});

it('refuses empty and impossible vital signs', function (array $input, string $field): void {
    $this->postJson($this->url, $input)->assertUnprocessable()->assertJsonValidationErrorFor($field);

    expect(PatientVital::query()->count())->toBe(0);
})->with([
    'nothing measured' => [['bp' => '', 'temperature_unit' => 'c'], 'vitals'],
    'half a blood pressure' => [['bp' => '120/'], 'bp'],
    'oxygen above 100' => [['spo2' => '101'], 'spo2'],
    'celsius typed as fahrenheit' => [['temperature' => '37', 'temperature_unit' => 'f'], 'temperature'],
    'centimetres typed as inches' => [['height' => '160', 'height_unit' => 'in'], 'height'],
]);

it('shows added and saved-prescription vital signs together, newest first', function (): void {
    $write = function (string $status, string $date): int {
        $id = Prescription::query()->create(['doctor_id' => $this->doctor->id, 'patient_id' => $this->patient['id'], 'status' => $status, 'date' => $date])->id;
        PrescriptionVital::query()->where('prescription_id', $id)->delete();
        PrescriptionVital::query()->insert(['prescription_id' => $id, 'heart_rate' => 90]);

        return $id;
    };
    $chamber = Chamber::factory()->create(['doctor_id' => $this->doctor->id]);
    $older = $write('finalized', now()->subDays(3)->toDateString());
    $write('draft', now()->toDateString());
    $write('voided', now()->toDateString());
    $added = $this->postJson($this->url, ['rbs' => '6.4'])->assertCreated()->json('data.id');

    $this->get("/dashboard/prescriptions/patients/{$this->patient['id']}")->assertInertia(fn (Assert $page) => $page
        ->has('vitals', 2)
        ->where('vitals.0.id', $added)
        ->where('vitals.0.vitals.rbs', '6.4')
        ->where('vitals.1.id', null)
        ->where('vitals.1.prescription_id', $older)
        ->where('vitals.1.vitals.pulse', '90')
        ->where('chambers.0.id', $chamber->id));
});

it('keeps each doctor vital signs private', function (): void {
    $id = $this->postJson($this->url, ['pulse' => '72'])->json('data.id');
    $other = User::factory()->create();
    Doctor::factory()->create(['user_id' => $other->id]);

    $this->actingAs($other)->postJson($this->url, ['pulse' => '72'])->assertNotFound();
    $this->postJson('/dashboard/rx-api/patients', ['name' => 'Rahela Khatun', 'gender' => 'female', 'phone' => '01711223344'])->assertCreated();
    $this->get("/dashboard/prescriptions/patients/{$this->patient['id']}")->assertInertia(fn (Assert $page) => $page->has('vitals', 0));
    $this->deleteJson("{$this->url}/{$id}")->assertNotFound();

    $this->actingAs($this->user)->deleteJson("{$this->url}/{$id}")->assertNoContent();
    expect(PatientVital::query()->count())->toBe(0);
});
