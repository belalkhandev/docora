<?php

use App\Modules\Appointments\Models\Appointment;
use App\Modules\Assistants\Enums\AssistantPermission;
use App\Modules\Assistants\Models\Assistant;
use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Chambers\Database\Factories\ChamberFactory;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Prescriptions\Models\Prescription;
use App\Modules\Prescriptions\Support\RxDefaults;
use Carbon\CarbonImmutable;

function apDoctor(): array
{
    $user = User::factory()->create();
    $doctor = Doctor::factory()->create(['user_id' => $user->id]);
    $schedule = ChamberFactory::schedule([], '00:00', '23:59');
    $main = Chamber::factory()->create(['doctor_id' => $doctor->id, 'schedule' => $schedule]);
    $branch = Chamber::factory()->create(['doctor_id' => $doctor->id, 'schedule' => $schedule]);

    return [$user, $doctor, $main, $branch];
}

function apAssistant(Doctor $doctor, array $chambers, ?array $permissions): User
{
    $user = User::factory()->role(UserRole::Assistant)->create();
    $assistant = Assistant::query()->create(['doctor_id' => $doctor->id, 'user_id' => $user->id, 'permissions' => $permissions]);
    $assistant->chambers()->sync(array_map(fn (Chamber $chamber): int => $chamber->id, $chambers));

    return $user;
}

function apPayload(Chamber $chamber, array $overrides = []): array
{
    return [
        'chamber_id' => $chamber->id,
        'date' => CarbonImmutable::now()->addDay()->toDateString(),
        'patient_name' => 'Karim Uddin',
        'patient_phone' => '01712345678',
        'patient_gender' => 'male',
        'patient_age' => 40,
        ...$overrides,
    ];
}

function apContent(): array
{
    return [
        ...RxDefaults::content(),
        'diagnoses' => [['text' => 'Viral fever', 'certainty' => 'confirmed']],
    ];
}

function apDraft(User $doctorUser, Doctor $doctor, ?Chamber $chamber = null, string $phone = '01711223344'): array
{
    $patient = sharedPatient($doctor, ['name' => 'Patient '.$phone, 'phone' => $phone, 'gender' => 'female']);

    return test()->actingAs($doctorUser)
        ->postJson('/api/v1/doctor/rx/prescriptions', ['patient_id' => $patient->id, 'chamber_id' => $chamber?->id])
        ->assertCreated()
        ->json('data');
}

function apFinalized(User $doctorUser, Doctor $doctor, string $phone = '01900000001', ?Chamber $chamber = null): array
{
    $draft = apDraft($doctorUser, $doctor, $chamber, $phone);

    test()->actingAs($doctorUser)->putJson("/api/v1/doctor/rx/prescriptions/{$draft['id']}", [
        'content' => apContent(), 'date' => $draft['date'], 'lock_version' => $draft['lock_version'], 'chamber_id' => $draft['chamber_id'],
    ])->assertOk();

    return test()->postJson("/api/v1/doctor/rx/prescriptions/{$draft['id']}/finalize")->assertOk()->json('data');
}

beforeEach(function (): void {
    $this->seed(CatalogSeeder::class);
});

it('gives existing assistants the default permission set', function (): void {
    [, $doctor, $main] = apDoctor();
    $assistant = apAssistant($doctor, [$main], null);

    expect(Assistant::query()->where('user_id', $assistant->id)->firstOrFail()->grantedPermissions())->toBe(AssistantPermission::defaults());

    $this->actingAs($assistant);
    $this->getJson('/api/v1/doctor/appointments')->assertOk();
    $this->postJson('/api/v1/doctor/appointments', apPayload($main))->assertCreated();
    $this->getJson('/api/v1/doctor/appointments/stats')->assertForbidden();
    $this->getJson('/api/v1/doctor/rx/drugs?q=na')->assertForbidden();
});

it('requires appointments.view to list and show appointments and filters them to the assistant chambers', function (): void {
    [, $doctor, $main, $branch] = apDoctor();
    $today = CarbonImmutable::now()->toDateString();
    $own = Appointment::factory()->create(['chamber_id' => $main->id, 'date' => $today]);
    $other = Appointment::factory()->create(['chamber_id' => $branch->id, 'date' => $today]);

    $this->actingAs(apAssistant($doctor, [$main], ['appointments.book']));
    $this->getJson('/api/v1/doctor/appointments')->assertForbidden();
    $this->getJson("/api/v1/doctor/appointments/{$own->id}")->assertForbidden();

    $this->actingAs(apAssistant($doctor, [$main], ['appointments.view']));
    $this->getJson('/api/v1/doctor/appointments')->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', $own->id);
    $this->getJson("/api/v1/doctor/appointments/{$own->id}")->assertOk();
    $this->getJson("/api/v1/doctor/appointments/{$other->id}")->assertNotFound();
});

it('requires stats.view for appointment stats', function (): void {
    [, $doctor, $main] = apDoctor();

    $this->actingAs(apAssistant($doctor, [$main], ['appointments.view']))->getJson('/api/v1/doctor/appointments/stats')->assertForbidden();
    $this->actingAs(apAssistant($doctor, [$main], ['stats.view']))->getJson('/api/v1/doctor/appointments/stats')->assertOk();
});

it('requires appointments.book to create and update appointments and blocks other chambers', function (): void {
    [, $doctor, $main, $branch] = apDoctor();
    $appointment = Appointment::factory()->create(['chamber_id' => $main->id, 'date' => CarbonImmutable::now()->addDay()->toDateString()]);

    $this->actingAs(apAssistant($doctor, [$main], ['appointments.view', 'appointments.status']));
    $this->postJson('/api/v1/doctor/appointments', apPayload($main))->assertForbidden();
    $this->putJson("/api/v1/doctor/appointments/{$appointment->id}", apPayload($main, ['patient_name' => 'Changed']))->assertForbidden();

    $this->actingAs(apAssistant($doctor, [$main], ['appointments.book']));
    $this->postJson('/api/v1/doctor/appointments', apPayload($main))->assertCreated()->assertJsonPath('data.status', 'pending');
    $this->postJson('/api/v1/doctor/appointments', apPayload($branch, ['patient_phone' => '01799999999']))->assertForbidden();
    $this->postJson('/api/v1/doctor/appointments', apPayload($main, ['status' => 'confirmed', 'patient_phone' => '01788888888']))->assertForbidden();
    $this->putJson("/api/v1/doctor/appointments/{$appointment->id}", apPayload($main, ['patient_name' => 'Changed', 'patient_phone' => $appointment->patient_phone]))
        ->assertOk()->assertJsonPath('data.patient_name', 'Changed');
    $this->putJson("/api/v1/doctor/appointments/{$appointment->id}", apPayload($branch, ['patient_phone' => $appointment->patient_phone]))->assertForbidden();
    $this->putJson("/api/v1/doctor/appointments/{$appointment->id}", apPayload($main, ['status' => 'confirmed', 'patient_phone' => $appointment->patient_phone]))->assertForbidden();
});

it('splits cancelling from other status changes', function (): void {
    [, $doctor, $main, $branch] = apDoctor();
    $date = CarbonImmutable::now()->addDay()->toDateString();
    $first = Appointment::factory()->create(['chamber_id' => $main->id, 'date' => $date]);
    $second = Appointment::factory()->create(['chamber_id' => $main->id, 'date' => $date]);
    $foreign = Appointment::factory()->create(['chamber_id' => $branch->id, 'date' => $date]);

    $this->actingAs(apAssistant($doctor, [$main], ['appointments.view']));
    $this->patchJson("/api/v1/doctor/appointments/{$first->id}/status", ['status' => 'confirmed'])->assertForbidden();

    $this->actingAs(apAssistant($doctor, [$main], ['appointments.book']));
    $this->patchJson("/api/v1/doctor/appointments/{$first->id}/status", ['status' => 'confirmed'])->assertForbidden();
    $this->patchJson("/api/v1/doctor/appointments/{$first->id}/status", ['status' => 'cancelled'])->assertOk()->assertJsonPath('data.status', 'cancelled');

    $this->actingAs(apAssistant($doctor, [$main], ['appointments.status']));
    $this->patchJson("/api/v1/doctor/appointments/{$second->id}/status", ['status' => 'cancelled'])->assertForbidden();
    $this->patchJson("/api/v1/doctor/appointments/{$second->id}/status", ['status' => 'confirmed'])->assertOk()->assertJsonPath('data.status', 'confirmed');
    $this->patchJson("/api/v1/doctor/appointments/{$foreign->id}/status", ['status' => 'confirmed'])->assertNotFound();
});

it('leaves doctors unaffected by assistant permissions', function (): void {
    [$user, , $main, $branch] = apDoctor();
    $appointment = Appointment::factory()->create(['chamber_id' => $branch->id, 'date' => CarbonImmutable::now()->addDay()->toDateString()]);

    $this->actingAs($user);
    $this->getJson('/api/v1/doctor/appointments/stats')->assertOk();
    $this->postJson('/api/v1/doctor/appointments', apPayload($main, ['status' => 'confirmed']))->assertCreated();
    $this->patchJson("/api/v1/doctor/appointments/{$appointment->id}/status", ['status' => 'confirmed'])->assertOk();
    $this->getJson('/api/v1/doctor/rx/templates')->assertOk();
    $this->getJson('/api/v1/doctor/rx/prescriptions')->assertOk();
});

it('requires prescriptions.draft to write drafts and use the editor helpers', function (): void {
    [$doctorUser, $doctor, $main] = apDoctor();
    $patient = sharedPatient($doctor, ['name' => 'Rahela Khatun', 'phone' => '01711223344', 'gender' => 'female']);

    $this->actingAs(apAssistant($doctor, [$main], AssistantPermission::defaults()));
    $this->postJson('/api/v1/doctor/rx/prescriptions', ['patient_id' => $patient->id])->assertForbidden();
    foreach (['drugs?q=na', 'dosage?name=Napa', 'terms?type=complaint', 'generic?name=Napa', 'custom-suggestions?section=custom_abcd', 'templates', 'settings'] as $path) {
        $this->getJson("/api/v1/doctor/rx/{$path}")->assertForbidden();
    }
    $this->postJson('/api/v1/doctor/rx/safety-check', ['medicines' => [], 'allergies' => []])->assertForbidden();

    $assistant = apAssistant($doctor, [$main], ['prescriptions.draft']);
    $this->actingAs($assistant);
    foreach (['drugs?q=na', 'dosage?name=Napa', 'terms?type=complaint', 'generic?name=Napa', 'custom-suggestions?section=custom_abcd', 'templates', 'settings'] as $path) {
        $this->getJson("/api/v1/doctor/rx/{$path}")->assertOk();
    }
    $this->postJson('/api/v1/doctor/rx/safety-check', ['medicines' => [], 'allergies' => []])->assertOk();

    $draft = $this->postJson('/api/v1/doctor/rx/prescriptions', ['patient_id' => $patient->id, 'chamber_id' => $main->id])->assertCreated()->json('data');
    expect(Prescription::query()->whereKey($draft['id'])->value('created_by_user_id'))->toBe($assistant->id);

    $this->putJson("/api/v1/doctor/rx/prescriptions/{$draft['id']}", [
        'content' => apContent(), 'date' => $draft['date'], 'lock_version' => $draft['lock_version'], 'chamber_id' => $main->id,
    ])->assertOk()->assertJsonPath('data.content.diagnoses.0.text', 'Viral fever');

    $doctorDraft = apDraft($doctorUser, $doctor, null, '01833445566');
    $this->actingAs($assistant)->getJson("/api/v1/doctor/rx/prescriptions/{$doctorDraft['id']}")->assertOk();
    $this->putJson("/api/v1/doctor/rx/prescriptions/{$doctorDraft['id']}", [
        'content' => apContent(), 'date' => $doctorDraft['date'], 'lock_version' => $doctorDraft['lock_version'], 'chamber_id' => $main->id,
    ])->assertOk()->assertJsonPath('data.chamber_id', $main->id);
});

it('keeps assistant drafts inside their chambers', function (): void {
    [$doctorUser, $doctor, $main, $branch] = apDoctor();
    $patient = sharedPatient($doctor, ['name' => 'Rahela Khatun', 'phone' => '01711223344', 'gender' => 'female']);
    $branchDraft = apDraft($doctorUser, $doctor, $branch);

    $this->actingAs(apAssistant($doctor, [$main], ['prescriptions.draft']));
    $this->postJson('/api/v1/doctor/rx/prescriptions', ['patient_id' => $patient->id, 'chamber_id' => $branch->id])->assertForbidden();
    $this->putJson("/api/v1/doctor/rx/prescriptions/{$branchDraft['id']}", [
        'content' => apContent(), 'date' => $branchDraft['date'], 'lock_version' => $branchDraft['lock_version'], 'chamber_id' => $main->id,
    ])->assertForbidden();
    $this->postJson("/api/v1/doctor/rx/prescriptions/{$branchDraft['id']}/submit")->assertForbidden();
});

it('requires prescriptions.view to read finalized prescriptions', function (): void {
    [$doctorUser, $doctor, $main] = apDoctor();
    $final = apFinalized($doctorUser, $doctor);
    $draft = apDraft($doctorUser, $doctor, null, '01822334455');

    $this->actingAs(apAssistant($doctor, [$main], ['appointments.view']));
    $this->getJson('/api/v1/doctor/rx/prescriptions')->assertForbidden();
    $this->getJson("/api/v1/doctor/rx/prescriptions/{$final['id']}")->assertForbidden();

    $this->actingAs(apAssistant($doctor, [$main], ['prescriptions.draft']));
    $this->getJson('/api/v1/doctor/rx/prescriptions')->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.status', 'draft');
    $this->getJson("/api/v1/doctor/rx/prescriptions/{$final['id']}")->assertForbidden();
    $this->getJson("/api/v1/doctor/rx/prescriptions/{$draft['id']}")->assertOk();
    $this->putJson("/api/v1/doctor/rx/prescriptions/{$final['id']}", [
        'content' => apContent(), 'date' => $final['date'], 'lock_version' => $final['lock_version'], 'chamber_id' => $main->id,
    ])->assertForbidden();

    $this->actingAs(apAssistant($doctor, [$main], ['prescriptions.view']));
    $this->getJson('/api/v1/doctor/rx/prescriptions')->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.status', 'finalized');
    $this->getJson("/api/v1/doctor/rx/prescriptions/{$draft['id']}")->assertForbidden();
    $this->getJson("/api/v1/doctor/rx/prescriptions/{$final['id']}")->assertOk()->assertJsonPath('data.status', 'finalized');
    $this->postJson('/api/v1/doctor/rx/prescriptions', ['patient_id' => $final['patient']['id']])->assertForbidden();
});

it('never lets an assistant use doctor-only prescription actions', function (): void {
    [$doctorUser, $doctor, $main] = apDoctor();
    $final = apFinalized($doctorUser, $doctor);
    $draft = apDraft($doctorUser, $doctor);
    $template = $this->actingAs($doctorUser)->postJson('/api/v1/doctor/rx/templates', ['name' => 'Fever', 'content' => apContent()])->assertCreated()->json('data');

    $this->actingAs(apAssistant($doctor, [$main], AssistantPermission::values()));

    $this->postJson("/api/v1/doctor/rx/prescriptions/{$draft['id']}/finalize")->assertForbidden();
    $this->postJson("/api/v1/doctor/rx/prescriptions/{$final['id']}/amend", ['reason' => 'Typo'])->assertForbidden();
    $this->postJson("/api/v1/doctor/rx/prescriptions/{$final['id']}/void", ['reason' => 'Wrong'])->assertForbidden();
    $this->postJson("/api/v1/doctor/rx/prescriptions/{$final['id']}/follow-up")->assertForbidden();
    $this->postJson('/api/v1/doctor/rx/templates', ['name' => 'X', 'content' => apContent()])->assertForbidden();
    $this->putJson("/api/v1/doctor/rx/templates/{$template['id']}", ['name' => 'Y'])->assertForbidden();
    $this->deleteJson("/api/v1/doctor/rx/templates/{$template['id']}")->assertForbidden();
    $this->putJson('/api/v1/doctor/rx/settings/print', [])->assertForbidden();
    $this->putJson('/api/v1/doctor/rx/dosage-defaults', ['name' => 'Napa', 'steps' => [['frequency' => '1+1+1']]])->assertForbidden();
    $this->deleteJson('/api/v1/doctor/rx/dosage-defaults/1')->assertForbidden();

    expect(Prescription::query()->whereKey($draft['id'])->value('status')->value)->toBe('draft')
        ->and(Prescription::query()->whereKey($final['id'])->value('status')->value)->toBe('finalized');
});

it('guards patient endpoints by appointments.view, prescriptions.draft and patients.manage', function (): void {
    [, $doctor, $main] = apDoctor();
    $patient = sharedPatient($doctor, ['name' => 'Rahela Khatun', 'phone' => '01711223344', 'gender' => 'female']);
    $body = ['name' => 'Rahela Khatun', 'gender' => 'female', 'phone' => '01711223344'];

    $this->actingAs(apAssistant($doctor, [$main], ['patients.manage']));
    $this->getJson('/api/v1/doctor/rx/patients?q=rah')->assertForbidden();
    $this->getJson("/api/v1/doctor/rx/patients/{$patient->id}")->assertForbidden();
    $this->postJson('/api/v1/doctor/rx/patients', ['name' => 'New Patient', 'gender' => 'male'])->assertCreated();
    $this->putJson("/api/v1/doctor/rx/patients/{$patient->id}", $body)->assertOk();
    $this->postJson("/api/v1/doctor/rx/patients/{$patient->id}/vitals", ['pulse' => '72'])->assertCreated();

    $this->actingAs(apAssistant($doctor, [$main], ['appointments.view']));
    $this->getJson('/api/v1/doctor/rx/patients?q=rah')->assertOk()->assertJsonCount(1, 'data');
    $this->getJson("/api/v1/doctor/rx/patients/{$patient->id}")->assertOk();
    $this->postJson('/api/v1/doctor/rx/patients', ['name' => 'Another', 'gender' => 'male'])->assertForbidden();
    $this->putJson("/api/v1/doctor/rx/patients/{$patient->id}", $body)->assertForbidden();
    $this->postJson("/api/v1/doctor/rx/patients/{$patient->id}/vitals", ['pulse' => '72'])->assertForbidden();

    $this->actingAs(apAssistant($doctor, [$main], ['prescriptions.draft']));
    $this->getJson("/api/v1/doctor/rx/patients/{$patient->id}")->assertOk();
});

it('isolates an assistant from another doctor\'s data', function (): void {
    [$userA, $doctorA, $mainA] = apDoctor();
    [$userB, $doctorB, $mainB] = apDoctor();
    $foreignAppointment = Appointment::factory()->create(['chamber_id' => $mainB->id, 'date' => CarbonImmutable::now()->toDateString()]);
    $foreignDraft = apDraft($userB, $doctorB, null, '01944556677');
    $foreignPatient = $foreignDraft['patient']['id'];
    apDraft($userA, $doctorA);

    $this->actingAs(apAssistant($doctorA, [$mainA], AssistantPermission::values()));

    $this->getJson('/api/v1/doctor/appointments')->assertOk()->assertJsonPath('meta.total', 0);
    $this->getJson("/api/v1/doctor/appointments/{$foreignAppointment->id}")->assertNotFound();
    $this->postJson('/api/v1/doctor/appointments', apPayload($mainB))->assertForbidden();
    $this->getJson('/api/v1/doctor/rx/prescriptions')->assertOk()->assertJsonPath('meta.total', 1);
    $this->getJson("/api/v1/doctor/rx/prescriptions/{$foreignDraft['id']}")->assertNotFound();
    $this->postJson("/api/v1/doctor/rx/prescriptions/{$foreignDraft['id']}/submit")->assertNotFound();
    $this->getJson("/api/v1/doctor/rx/patients/{$foreignPatient}")->assertNotFound();
    $this->postJson('/api/v1/doctor/rx/prescriptions', ['patient_id' => $foreignPatient])->assertNotFound();
});

it('lets an assistant submit a draft for the doctor to review', function (): void {
    [$doctorUser, $doctor, $main] = apDoctor();
    $patient = sharedPatient($doctor, ['name' => 'Rahela Khatun', 'phone' => '01711223344', 'gender' => 'female']);
    $final = apFinalized($doctorUser, $doctor);
    $assistant = apAssistant($doctor, [$main], ['prescriptions.draft']);

    $this->actingAs(apAssistant($doctor, [$main], ['prescriptions.view']));
    $this->postJson("/api/v1/doctor/rx/prescriptions/{$final['id']}/submit")->assertForbidden();

    $this->actingAs($assistant);
    $draft = $this->postJson('/api/v1/doctor/rx/prescriptions', ['patient_id' => $patient->id])->assertCreated()->json('data');
    expect($draft['submitted_at'])->toBeNull();

    $this->putJson("/api/v1/doctor/rx/prescriptions/{$draft['id']}", [
        'content' => apContent(), 'date' => $draft['date'], 'lock_version' => $draft['lock_version'], 'chamber_id' => $main->id,
    ])->assertOk();

    $submitted = $this->postJson("/api/v1/doctor/rx/prescriptions/{$draft['id']}/submit")->assertOk()->json('data');
    expect($submitted['submitted_at'])->not->toBeNull()
        ->and($submitted['status'])->toBe('draft')
        ->and(Prescription::query()->whereKey($draft['id'])->value('submitted_by_user_id'))->toBe($assistant->id);

    $this->postJson("/api/v1/doctor/rx/prescriptions/{$final['id']}/submit")->assertForbidden();
    $this->postJson("/api/v1/doctor/rx/prescriptions/{$draft['id']}/finalize")->assertForbidden();

    $edited = $this->putJson("/api/v1/doctor/rx/prescriptions/{$draft['id']}", [
        'content' => apContent(), 'date' => $draft['date'], 'lock_version' => $submitted['lock_version'], 'chamber_id' => $main->id,
    ])->assertOk()->json('data');
    expect($edited['submitted_at'])->toBeNull();
    $submitted = $this->postJson("/api/v1/doctor/rx/prescriptions/{$draft['id']}/submit")->assertOk()->json('data');

    $this->actingAs($doctorUser);
    $this->getJson('/api/v1/doctor/rx/prescriptions?submitted=1')
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.id', $draft['id'])
        ->assertJsonPath('data.0.submitted_at', $submitted['submitted_at']);
    $this->getJson('/api/v1/doctor/rx/prescriptions')->assertOk()->assertJsonPath('meta.total', 2);
    $this->getJson("/api/v1/doctor/rx/prescriptions/{$draft['id']}")->assertOk()->assertJsonPath('data.submitted_at', $submitted['submitted_at']);
    $this->postJson("/api/v1/doctor/rx/prescriptions/{$final['id']}/submit")->assertUnprocessable();

    $this->postJson("/api/v1/doctor/rx/prescriptions/{$draft['id']}/finalize")->assertOk()->assertJsonPath('data.status', 'finalized');
    $this->getJson('/api/v1/doctor/rx/prescriptions?submitted=1')->assertOk()->assertJsonPath('meta.total', 0);
});

it('describes the doctor and permissions on /auth/me', function (): void {
    [$doctorUser, $doctor, $main, $branch] = apDoctor();

    $this->actingAs($doctorUser)->getJson('/api/v1/auth/me')
        ->assertOk()
        ->assertJsonPath('data.id', $doctorUser->id)
        ->assertJsonPath('data.role', 'doctor')
        ->assertJsonPath('data.contacts_verified', true)
        ->assertJsonPath('data.doctor', ['id' => $doctor->id, 'name' => $doctor->fullName(), 'status' => 'published'])
        ->assertJsonPath('data.chambers', [['id' => $main->id, 'name' => $main->name], ['id' => $branch->id, 'name' => $branch->name]])
        ->assertJsonPath('data.permissions', [...AssistantPermission::values(), 'prescriptions.finalize', 'prescriptions.amend', 'prescriptions.void']);

    $assistant = apAssistant($doctor, [$branch], ['prescriptions.draft', 'appointments.view']);

    $this->actingAs($assistant)->getJson('/api/v1/auth/me')
        ->assertOk()
        ->assertJsonStructure(['data' => ['id', 'name', 'email', 'phone', 'role', 'contacts_verified', 'doctor' => ['id', 'name'], 'chambers', 'permissions']])
        ->assertJsonPath('data.role', 'assistant')
        ->assertJsonPath('data.doctor.id', $doctor->id)
        ->assertJsonPath('data.chambers', [['id' => $branch->id, 'name' => $branch->name]])
        ->assertJsonPath('data.permissions', ['appointments.view', 'prescriptions.draft']);

    $this->actingAs(apAssistant($doctor, [$main], null))->getJson('/api/v1/auth/me')
        ->assertJsonPath('data.permissions', AssistantPermission::defaults());

    $this->actingAs(User::factory()->role(UserRole::Patient)->create())->getJson('/api/v1/auth/me')
        ->assertOk()
        ->assertJsonPath('data.doctor', null)
        ->assertJsonPath('data.chambers', [])
        ->assertJsonPath('data.permissions', []);
});

it('lets the doctor set assistant permissions from the dashboard', function (): void {
    [$doctorUser, , $main] = apDoctor();
    $this->actingAs($doctorUser);

    $base = ['name' => 'Sabbir', 'email' => 'sabbir@example.com', 'phone' => '01799887766', 'chamber_ids' => [$main->id]];

    $this->post('/dashboard/assistants', [...$base, 'permissions' => ['appointments.view', 'prescriptions.finalize']])
        ->assertSessionHasErrors('permissions.1');

    $this->post('/dashboard/assistants', $base)->assertSessionHasNoErrors();
    $assistant = Assistant::query()->firstOrFail();
    expect($assistant->permissions)->toBe(AssistantPermission::defaults());

    $this->put("/dashboard/assistants/{$assistant->id}", [...$base, 'permissions' => ['prescriptions.draft', 'stats.view']])->assertSessionHasNoErrors();
    expect($assistant->fresh()->permissions)->toBe(['prescriptions.draft', 'stats.view']);

    $this->put("/dashboard/assistants/{$assistant->id}", $base)->assertSessionHasNoErrors();
    expect($assistant->fresh()->permissions)->toBe(['prescriptions.draft', 'stats.view']);

    $this->put("/dashboard/assistants/{$assistant->id}", [...$base, 'permissions' => []])->assertSessionHasNoErrors();
    expect($assistant->fresh()->grantedPermissions())->toBe([]);

    $this->get('/dashboard/assistants')->assertInertia(fn ($page) => $page->where('assistants.0.permissions', []));
});

function apFinish(User $doctorUser, array $draft): array
{
    test()->actingAs($doctorUser)->putJson("/api/v1/doctor/rx/prescriptions/{$draft['id']}", [
        'content' => apContent(), 'date' => $draft['date'], 'lock_version' => $draft['lock_version'], 'chamber_id' => $draft['chamber_id'],
    ])->assertOk();

    return test()->postJson("/api/v1/doctor/rx/prescriptions/{$draft['id']}/finalize")->assertOk()->json('data');
}

it('applies assistant permissions to the web dashboard appointment pages', function (): void {
    [$doctorUser, $doctor, $main] = apDoctor();
    $appointment = Appointment::factory()->create(['chamber_id' => $main->id, 'date' => CarbonImmutable::now()->addDay()->toDateString()]);
    $body = apPayload($main, ['patient_phone' => $appointment->patient_phone]);

    $this->actingAs(apAssistant($doctor, [$main], []));
    $this->get('/dashboard')->assertForbidden();
    $this->get('/dashboard/appointments')->assertForbidden();
    $this->get('/dashboard/appointments/new')->assertForbidden();
    $this->post('/dashboard/appointments', apPayload($main, ['patient_phone' => '01755555555']))->assertForbidden();
    $this->get("/dashboard/appointments/{$appointment->id}/edit")->assertForbidden();
    $this->put("/dashboard/appointments/{$appointment->id}", $body)->assertForbidden();
    $this->patch("/dashboard/appointments/{$appointment->id}/status", ['status' => 'confirmed'])->assertForbidden();
    expect(Appointment::query()->count())->toBe(1);

    $this->actingAs(apAssistant($doctor, [$main], ['appointments.view']));
    $this->get('/dashboard')->assertRedirect('/dashboard/appointments');
    $this->get('/dashboard/appointments?view=all')->assertOk()->assertInertia(fn ($page) => $page->where('stats', null)->has('appointments', 1));
    $this->get("/dashboard/appointments/{$appointment->id}/edit")->assertOk();
    $this->get('/dashboard/appointments/new')->assertForbidden();
    $this->put("/dashboard/appointments/{$appointment->id}", $body)->assertForbidden();
    $this->patch("/dashboard/appointments/{$appointment->id}/status", ['status' => 'confirmed'])->assertForbidden();

    $this->actingAs(apAssistant($doctor, [$main], ['appointments.view', 'stats.view']));
    $this->get('/dashboard/appointments')->assertOk()->assertInertia(fn ($page) => $page->has('stats.today'));

    $this->actingAs(apAssistant($doctor, [$main], ['appointments.book', 'appointments.status']));
    $this->get('/dashboard/appointments/new')->assertOk();
    $this->post('/dashboard/appointments', apPayload($main, ['patient_phone' => '01755555555']))->assertRedirect('/dashboard/appointments');
    $this->put("/dashboard/appointments/{$appointment->id}", [...$body, 'patient_name' => 'Changed'])->assertRedirect();
    $this->patch("/dashboard/appointments/{$appointment->id}/status", ['status' => 'confirmed'])->assertRedirect();
    expect($appointment->fresh()->patient_name)->toBe('Changed')
        ->and($appointment->fresh()->status->value)->toBe('confirmed');

    $this->actingAs(apAssistant($doctor, [$main], AssistantPermission::values()));
    $this->getJson('/dashboard/rx-api/prescriptions')->assertForbidden();

    $this->actingAs($doctorUser);
    $this->get('/dashboard')->assertOk()->assertInertia(fn ($page) => $page->has('stats.today'));
    $this->get('/dashboard/appointments')->assertOk()->assertInertia(fn ($page) => $page->has('stats.today'));
});

it('restricts every prescription read and write to the assistant chambers', function (): void {
    [$doctorUser, $doctor, $main, $branch] = apDoctor();
    $branchDraft = apDraft($doctorUser, $doctor, $branch);
    $patientId = $branchDraft['patient']['id'];
    $branchFinal = apFinalized($doctorUser, $doctor, '01900000002', $branch);
    $sharedDraft = apDraft($doctorUser, $doctor, null, '01900000003');

    $this->actingAs(apAssistant($doctor, [$main], ['prescriptions.draft', 'prescriptions.view']));

    $mine = $this->postJson('/api/v1/doctor/rx/prescriptions', ['patient_id' => $patientId])->assertCreated()->json('data');
    expect($mine['id'])->not->toBe($branchDraft['id'])
        ->and($mine['chamber_id'])->toBe($main->id);

    $this->getJson("/api/v1/doctor/rx/prescriptions/{$branchDraft['id']}")->assertForbidden();
    $this->getJson("/api/v1/doctor/rx/prescriptions/{$branchFinal['id']}")->assertForbidden();
    $this->getJson("/api/v1/doctor/rx/prescriptions/{$sharedDraft['id']}")->assertOk();

    $ids = collect($this->getJson('/api/v1/doctor/rx/prescriptions')->assertOk()->json('data'))->pluck('id')->all();
    expect($ids)->toEqualCanonicalizing([$mine['id'], $sharedDraft['id']]);

    $this->getJson("/api/v1/doctor/rx/patients/{$patientId}")->assertOk()
        ->assertJsonCount(1, 'data.prescriptions')
        ->assertJsonPath('data.prescriptions.0.id', $mine['id']);

    $this->getJson('/api/v1/doctor/rx/prescriptions/overview')->assertOk()
        ->assertJsonPath('data.drafts', 2)
        ->assertJsonPath('data.finalized_today', 0);

    $this->actingAs($doctorUser);
    $this->getJson('/api/v1/doctor/rx/prescriptions/overview')->assertOk()
        ->assertJsonPath('data.drafts', 3)
        ->assertJsonPath('data.finalized_today', 1);
    $this->postJson('/api/v1/doctor/rx/prescriptions', ['patient_id' => $patientId])->assertCreated()->assertJsonPath('data.id', $branchDraft['id']);
});

it('returns prescription history on a patient only for the permissions that cover it', function (): void {
    [$doctorUser, $doctor, $main] = apDoctor();
    $final = apFinalized($doctorUser, $doctor, '01711223344');
    $patientId = $final['patient']['id'];
    apDraft($doctorUser, $doctor, null, '01711223344');

    $statuses = fn (array $permissions): array => collect(
        $this->actingAs(apAssistant($doctor, [$main], $permissions))
            ->getJson("/api/v1/doctor/rx/patients/{$patientId}")
            ->assertOk()
            ->assertJsonPath('data.patient.id', $patientId)
            ->json('data.prescriptions')
    )->pluck('status')->all();

    expect($statuses(['appointments.view']))->toBe([])
        ->and($statuses(['appointments.view', 'prescriptions.draft']))->toBe(['draft'])
        ->and($statuses(['appointments.view', 'prescriptions.view']))->toBe(['finalized'])
        ->and($statuses(['prescriptions.draft', 'prescriptions.view']))->toBe(['draft', 'finalized']);
});

it('keeps finalized counts and written appointments from draft-only assistants and other chambers', function (): void {
    [$doctorUser, $doctor, $main, $branch] = apDoctor();
    $today = CarbonImmutable::now()->toDateString();
    $mainVisit = Appointment::factory()->create(['chamber_id' => $main->id, 'date' => $today, 'status' => 'confirmed']);
    $branchVisit = Appointment::factory()->create(['chamber_id' => $branch->id, 'date' => $today, 'status' => 'confirmed']);

    foreach ([$mainVisit, $branchVisit] as $visit) {
        apFinish($doctorUser, $this->actingAs($doctorUser)->postJson('/api/v1/doctor/rx/prescriptions', ['appointment_id' => $visit->id])->assertCreated()->json('data'));
    }
    $voided = apFinalized($doctorUser, $doctor, '01900000004', $main);
    $this->postJson("/api/v1/doctor/rx/prescriptions/{$voided['id']}/void", ['reason' => 'Wrong'])->assertOk();
    apDraft($doctorUser, $doctor, $main, '01900000005');

    $this->actingAs(apAssistant($doctor, [$main], ['prescriptions.draft']));
    $this->getJson('/api/v1/doctor/rx/prescriptions/overview')->assertOk()
        ->assertExactJson(['data' => ['drafts' => 1, 'finalized_today' => 0, 'finalized_this_month' => 0, 'voided' => 0]]);
    $this->getJson('/api/v1/doctor/rx/prescriptions/written')->assertOk()->assertExactJson(['data' => []]);

    $this->actingAs(apAssistant($doctor, [$main], ['prescriptions.view']));
    $this->getJson('/api/v1/doctor/rx/prescriptions/overview')->assertOk()
        ->assertExactJson(['data' => ['drafts' => 0, 'finalized_today' => 1, 'finalized_this_month' => 1, 'voided' => 1]]);
    $this->getJson('/api/v1/doctor/rx/prescriptions/written')->assertOk()->assertExactJson(['data' => [$mainVisit->id]]);

    $this->actingAs($doctorUser);
    $this->getJson('/api/v1/doctor/rx/prescriptions/overview')->assertOk()
        ->assertExactJson(['data' => ['drafts' => 1, 'finalized_today' => 2, 'finalized_this_month' => 2, 'voided' => 1]]);
    expect($this->getJson('/api/v1/doctor/rx/prescriptions/written')->assertOk()->json('data'))->toEqualCanonicalizing([$mainVisit->id, $branchVisit->id]);
});

it('hides amend and follow-up drafts from assistants without prescriptions.view', function (): void {
    [$doctorUser, $doctor, $main] = apDoctor();
    $first = apFinalized($doctorUser, $doctor, '01900000006', $main);
    $second = apFinalized($doctorUser, $doctor, '01900000007', $main);
    $amend = $this->actingAs($doctorUser)->postJson("/api/v1/doctor/rx/prescriptions/{$first['id']}/amend", ['reason' => 'Typo'])->assertCreated()->json('data');
    $followUp = $this->postJson("/api/v1/doctor/rx/prescriptions/{$second['id']}/follow-up")->assertCreated()->json('data');

    $this->actingAs(apAssistant($doctor, [$main], ['prescriptions.draft']));
    $this->getJson('/api/v1/doctor/rx/prescriptions')->assertOk()->assertJsonPath('meta.total', 0);
    foreach ([$amend, $followUp] as $copy) {
        $this->getJson("/api/v1/doctor/rx/prescriptions/{$copy['id']}")->assertForbidden();
        $this->putJson("/api/v1/doctor/rx/prescriptions/{$copy['id']}", [
            'content' => apContent(), 'date' => $copy['date'], 'lock_version' => $copy['lock_version'], 'chamber_id' => $main->id,
        ])->assertForbidden();
        $this->postJson("/api/v1/doctor/rx/prescriptions/{$copy['id']}/submit")->assertForbidden();
    }

    $this->actingAs(apAssistant($doctor, [$main], ['prescriptions.draft', 'prescriptions.view']));
    $this->getJson('/api/v1/doctor/rx/prescriptions?status=draft')->assertOk()->assertJsonPath('meta.total', 2);
    $this->getJson("/api/v1/doctor/rx/prescriptions/{$amend['id']}")->assertOk();
    $this->postJson("/api/v1/doctor/rx/prescriptions/{$followUp['id']}/submit")->assertOk();
});

it('never lets an assistant leave a draft without a chamber', function (): void {
    [$doctorUser, $doctor, $main, $branch] = apDoctor();
    $patient = sharedPatient($doctor, ['name' => 'Rahela Khatun', 'phone' => '01711223344', 'gender' => 'female']);
    $other = sharedPatient($doctor, ['name' => 'Jamal Hossain', 'phone' => '01711223355', 'gender' => 'male']);
    $visit = Appointment::factory()->create(['chamber_id' => $branch->id, 'date' => CarbonImmutable::now()->toDateString()]);

    $this->actingAs(apAssistant($doctor, [$main, $branch], ['prescriptions.draft']));
    $this->postJson('/api/v1/doctor/rx/prescriptions', ['patient_id' => $patient->id])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['chamber_id' => __('prescriptions::messages.chamber_required')]);
    $this->postJson('/api/v1/doctor/rx/prescriptions', ['appointment_id' => $visit->id])->assertCreated()->assertJsonPath('data.chamber_id', $branch->id);
    $draft = $this->postJson('/api/v1/doctor/rx/prescriptions', ['patient_id' => $patient->id, 'chamber_id' => $main->id])->assertCreated()->json('data');
    $this->putJson("/api/v1/doctor/rx/prescriptions/{$draft['id']}", [
        'content' => apContent(), 'date' => $draft['date'], 'lock_version' => $draft['lock_version'], 'chamber_id' => null,
    ])->assertUnprocessable()->assertJsonValidationErrors(['chamber_id' => __('prescriptions::messages.chamber_required')]);
    expect(Prescription::query()->whereKey($draft['id'])->value('chamber_id'))->toBe($main->id);

    $this->actingAs(apAssistant($doctor, [$main], ['prescriptions.draft']));
    $this->postJson('/api/v1/doctor/rx/prescriptions', ['patient_id' => $other->id])->assertCreated()->assertJsonPath('data.chamber_id', $main->id);

    $this->actingAs($doctorUser);
    $nila = sharedPatient($doctor, ['name' => 'Nila Akter', 'phone' => '01711223366', 'gender' => 'female']);
    $doctorDraft = $this->postJson('/api/v1/doctor/rx/prescriptions', ['patient_id' => $nila->id])->assertCreated()->assertJsonPath('data.chamber_id', null)->json('data');
    $this->putJson("/api/v1/doctor/rx/prescriptions/{$doctorDraft['id']}", [
        'content' => apContent(), 'date' => $doctorDraft['date'], 'lock_version' => $doctorDraft['lock_version'], 'chamber_id' => null,
    ])->assertOk();
});

it('shows an assistant nothing when they filter prescriptions by a chamber that is not theirs', function (): void {
    [$doctorUser, $doctor, $main, $branch] = apDoctor();
    $own = apDraft($doctorUser, $doctor, $main);
    apDraft($doctorUser, $doctor, $branch, '01711223355');

    $this->actingAs(apAssistant($doctor, [$main], ['prescriptions.draft']));

    $this->getJson("/api/v1/doctor/rx/prescriptions?chamber_id={$main->id}")
        ->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', $own['id']);
    $this->getJson("/api/v1/doctor/rx/prescriptions?chamber_id={$branch->id}")
        ->assertOk()->assertJsonPath('meta.total', 0);
});
