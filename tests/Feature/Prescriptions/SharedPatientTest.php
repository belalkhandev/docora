<?php

declare(strict_types=1);

use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Prescriptions\Models\DoctorPatient;
use App\Modules\Prescriptions\Models\Patient;

beforeEach(fn () => $this->seed([CatalogSeeder::class]));

function sharedDoctor(): array
{
    $user = User::factory()->create();

    return [$user, Doctor::factory()->create(['user_id' => $user->id])];
}

it('shares one patient between doctors and keeps each doctor record separate', function (): void {
    [$first] = sharedDoctor();
    [$second, $secondDoctor] = sharedDoctor();

    $one = $this->actingAs($first)->postJson('/dashboard/rx-api/patients', ['name' => 'Rahela Khatun', 'gender' => 'female', 'phone' => '01711223344', 'notes' => 'first doctor note'])->assertCreated()->json('data');
    $two = $this->actingAs($second)->postJson('/dashboard/rx-api/patients', ['name' => ' rahela khatun', 'gender' => 'female', 'phone' => '+880 1711-223344', 'notes' => 'second doctor note'])->assertCreated()->json('data');

    expect(Patient::query()->count())->toBe(1)
        ->and(DoctorPatient::query()->count())->toBe(2)
        ->and($two['id'])->toBe($one['id'])
        ->and($two['notes'])->toBe('second doctor note')
        ->and($one['notes'])->toBe('first doctor note');

    $this->getJson('/dashboard/rx-api/patients')->assertJsonCount(1, 'data')->assertJsonPath('data.0.notes', 'second doctor note');
    expect(DoctorPatient::query()->where('doctor_id', $secondDoctor->id)->count())->toBe(1);
});

it('treats a different name on the same phone as a child of the first patient', function (): void {
    [$user] = sharedDoctor();
    [$other] = sharedDoctor();

    $parent = $this->actingAs($user)->postJson('/dashboard/rx-api/patients', ['name' => 'Rahela Khatun', 'gender' => 'female', 'phone' => '01711223344'])->json('data');
    $child = $this->actingAs($other)->postJson('/dashboard/rx-api/patients', ['name' => 'Rafi Khatun', 'gender' => 'male', 'phone' => '01711223344'])->json('data');
    $sibling = $this->actingAs($other)->postJson('/dashboard/rx-api/patients', ['name' => 'Rima Khatun', 'gender' => 'female', 'phone' => '01711223344'])->json('data');

    expect(Patient::query()->find($parent['id'])->parent_id)->toBeNull()
        ->and(Patient::query()->find($child['id'])->parent_id)->toBe($parent['id'])
        ->and(Patient::query()->find($sibling['id'])->parent_id)->toBe($parent['id'])
        ->and(Patient::query()->count())->toBe(3);
});

it('never shares patients without a phone and hides other doctors patients', function (): void {
    [$user] = sharedDoctor();
    [$other] = sharedDoctor();

    $a = $this->actingAs($user)->postJson('/dashboard/rx-api/patients', ['name' => 'No Phone', 'gender' => 'male'])->json('data');
    $b = $this->actingAs($other)->postJson('/dashboard/rx-api/patients', ['name' => 'No Phone', 'gender' => 'male'])->json('data');

    expect($a['id'])->not->toBe($b['id']);

    $this->actingAs($other)->getJson("/dashboard/rx-api/patients/{$a['id']}")->assertNotFound();
});

it('keeps shared identity fields untouched when another doctor edits their own copy', function (): void {
    [$first] = sharedDoctor();
    [$second] = sharedDoctor();

    $patient = $this->actingAs($first)->postJson('/dashboard/rx-api/patients', ['name' => 'Karim Uddin', 'gender' => 'male', 'phone' => '01811223344'])->json('data');
    $this->actingAs($second)->postJson('/dashboard/rx-api/patients', ['name' => 'Karim Uddin', 'gender' => 'male', 'phone' => '01811223344']);

    $this->putJson("/dashboard/rx-api/patients/{$patient['id']}", ['name' => 'Someone Else', 'gender' => 'male', 'phone' => '01811223344', 'notes' => 'mine'])
        ->assertOk()
        ->assertJsonPath('data.name', 'Karim Uddin')
        ->assertJsonPath('data.notes', 'mine');

    $this->actingAs($first)->getJson("/dashboard/rx-api/patients/{$patient['id']}")->assertJsonPath('data.patient.notes', null);
});
