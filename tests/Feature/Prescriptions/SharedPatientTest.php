<?php

use App\Modules\Appointments\Models\Appointment;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Prescriptions\Models\DoctorPatient;
use App\Modules\Prescriptions\Models\Patient;
use App\Modules\Prescriptions\Models\Prescription;
use Inertia\Testing\AssertableInertia as Assert;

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

it('shows the whole family on a main patient and only their own records on a sub patient', function (): void {
    [$user, $doctor] = sharedDoctor();
    [$other, $otherDoctor] = sharedDoctor();
    $add = fn (string $name, ?string $phone = '01711223344'): array => $this->postJson('/dashboard/rx-api/patients', ['name' => $name, 'gender' => 'female', 'phone' => $phone])->assertCreated()->json('data');
    $chamber = Chamber::factory()->create(['doctor_id' => $doctor->id]);
    $book = fn (string $name, string $date, array $with = []): int => Appointment::factory()->create(['chamber_id' => $chamber->id, 'patient_name' => $name, 'patient_phone' => '01711223344', 'date' => $date, ...$with])->id;

    $this->actingAs($user);
    $main = $add('Rahela Khatun');
    $child = $add('Rafi Khatun');
    $add('Other Phone', '01811223344');
    $alone = $add('No Phone', null);
    $this->actingAs($other);
    $add('Hidden Member');
    $add('Rahela Khatun');

    $mainVisit = $book('rahela khatun ', '2026-12-01');
    $childVisit = $book('Rafi Khatun', '2026-12-02');
    $renamedVisit = $book('Rafi', '2026-12-03');
    $book('Someone', '2026-12-04', ['patient_phone' => '01811223344']);
    $book('Rahela Khatun', '2026-12-05', ['chamber_id' => Chamber::factory()->create(['doctor_id' => $otherDoctor->id])->id]);

    $write = fn (int $patientId, array $with = []): int => Prescription::query()->create(['doctor_id' => $doctor->id, 'patient_id' => $patientId, 'status' => 'finalized', 'date' => '2026-12-01', ...$with])->id;
    $mainRx = $write($main['id']);
    $childRx = $write($child['id'], ['appointment_id' => $renamedVisit]);
    $voidedRx = $write($child['id'], ['status' => 'voided', 'date' => '2026-12-05']);
    Prescription::query()->create(['doctor_id' => $otherDoctor->id, 'patient_id' => $main['id'], 'status' => 'finalized', 'date' => '2026-12-01']);

    $ids = fn (array $expected): Closure => fn ($rows): bool => collect($rows)->pluck('id')->all() === $expected;

    $this->actingAs($user)->get("/dashboard/prescriptions/patients/{$main['id']}")->assertInertia(fn (Assert $page) => $page
        ->component('Dashboard/Prescriptions/PatientShow')
        ->where('isMain', true)
        ->where('parent', null)
        ->has('family', 1)
        ->where('family.0.id', $child['id'])
        ->where('family.0.visits', 1)
        ->where('family.0.last_visit', '2026-12-01')
        ->where('prescriptions', $ids([$voidedRx, $childRx, $mainRx]))
        ->where('appointments', $ids([$renamedVisit, $childVisit, $mainVisit])));

    $this->get("/dashboard/prescriptions/patients/{$child['id']}")->assertInertia(fn (Assert $page) => $page
        ->where('parent', ['id' => $main['id'], 'name' => 'Rahela Khatun'])
        ->has('family', 0)
        ->where('prescriptions', $ids([$voidedRx, $childRx]))
        ->where('appointments', $ids([$renamedVisit, $childVisit])));

    $this->get("/dashboard/prescriptions/patients/{$alone['id']}")->assertInertia(fn (Assert $page) => $page
        ->has('family', 0)->has('prescriptions', 0)->has('appointments', 0));
});

it('does not link to a main patient that only another doctor has', function (): void {
    [$user] = sharedDoctor();
    [$other] = sharedDoctor();

    $this->actingAs($other)->postJson('/dashboard/rx-api/patients', ['name' => 'Rahela Khatun', 'gender' => 'female', 'phone' => '01711223344']);
    $child = $this->actingAs($user)->postJson('/dashboard/rx-api/patients', ['name' => 'Rafi Khatun', 'gender' => 'male', 'phone' => '01711223344'])->json('data');

    $this->get("/dashboard/prescriptions/patients/{$child['id']}")->assertInertia(fn (Assert $page) => $page
        ->where('isMain', false)
        ->where('parent', null)
        ->has('family', 0));
});

it('makes a patient a child when their phone changes to one already in use', function (): void {
    [$user] = sharedDoctor();

    $late = $this->actingAs($user)->postJson('/dashboard/rx-api/patients', ['name' => 'Rafi Khatun', 'gender' => 'male'])->json('data');
    $main = $this->postJson('/dashboard/rx-api/patients', ['name' => 'Rahela Khatun', 'gender' => 'female', 'phone' => '01711223344'])->json('data');

    $this->putJson("/dashboard/rx-api/patients/{$late['id']}", ['name' => 'Rafi Khatun', 'gender' => 'male', 'phone' => '+880 1711-223344'])->assertOk();

    expect(Patient::query()->find($late['id'])->parent_id)->toBe($main['id'])
        ->and(Patient::query()->find($main['id'])->parent_id)->toBeNull();
});
