<?php

declare(strict_types=1);

use App\Modules\Appointments\Models\Appointment;
use App\Modules\Assistants\Enums\AssistantPermission;
use App\Modules\Assistants\Models\Assistant;
use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\DeviceToken;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Chambers\Database\Factories\ChamberFactory;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Models\Doctor;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function mobDoctor(): array
{
    $user = User::factory()->create();
    $doctor = Doctor::factory()->create(['user_id' => $user->id]);
    $chamber = Chamber::factory()->create(['doctor_id' => $doctor->id, 'schedule' => ChamberFactory::schedule([], '00:00', '23:59')]);

    return [$user, $doctor, $chamber];
}

function mobAssistant(Doctor $doctor, Chamber $chamber, ?array $permissions = null): User
{
    $user = User::factory()->role(UserRole::Assistant)->create();
    Assistant::query()->create(['doctor_id' => $doctor->id, 'user_id' => $user->id, 'permissions' => $permissions])->chambers()->sync([$chamber->id]);

    return $user;
}

function mobChamber(array $overrides = []): array
{
    return [
        'name' => 'Mobile Clinic',
        'area' => 'gulshan',
        'address' => 'Road 12, House 4',
        'phone' => '01712345678',
        'fee' => 900,
        'slot_minutes' => 20,
        'daily_limit' => 30,
        'advance_days' => 7,
        'auto_confirm' => true,
        'schedule' => ChamberFactory::schedule(['friday'], '16:00', '20:00', 20),
        ...$overrides,
    ];
}

beforeEach(function (): void {
    $this->seed(CatalogSeeder::class);
});

it('reads and updates the doctor profile and photo', function (): void {
    Storage::fake('public');
    [$user, $doctor] = mobDoctor();

    $this->actingAs($user)->getJson('/api/v1/doctor/profile')->assertOk()->assertJsonPath('data.slug', $doctor->slug);

    $this->putJson('/api/v1/doctor/profile', [
        'title' => 'Dr.',
        'first_name' => 'Mobile',
        'last_name' => 'Name',
        'specialties' => ['neurology'],
        'degrees' => 'MBBS',
        'email' => 'mobile@example.com',
        'phone' => '01812345678',
        'languages' => ['Bangla'],
        'services' => ['Consultation'],
        'years_of_experience' => 10,
        'education' => [],
        'experience' => [],
        'social' => ['facebook' => '', 'youtube' => '', 'website' => '', 'linkedin' => ''],
    ])->assertOk()->assertJsonPath('data.first_name', 'Mobile')->assertJsonPath('data.specialties', ['neurology']);

    expect($doctor->refresh()->first_name)->toBe('Mobile');

    $this->putJson('/api/v1/doctor/profile', ['first_name' => 'X', 'specialties' => ['nope']])->assertUnprocessable()->assertJsonValidationErrors('specialties.0');

    $this->post('/api/v1/doctor/profile/photo', ['photo' => UploadedFile::fake()->image('me.jpg', 300, 300)], ['Accept' => 'application/json'])
        ->assertOk()
        ->assertJsonPath('data.photo_url', fn (string $url): bool => str_contains($url, '/storage/doctors/'));

    $this->post('/api/v1/doctor/profile/photo', ['photo' => UploadedFile::fake()->create('x.pdf', 10)], ['Accept' => 'application/json'])->assertUnprocessable();
});

it('manages chambers over the api', function (): void {
    [$user, $doctor, $existing] = mobDoctor();
    $this->actingAs($user);

    $this->getJson('/api/v1/doctor/chambers')->assertOk()->assertJsonCount(1, 'data');

    $id = $this->postJson('/api/v1/doctor/chambers', mobChamber())->assertCreated()->assertJsonPath('data.name', 'Mobile Clinic')->json('data.id');

    $this->getJson("/api/v1/doctor/chambers/{$id}")->assertOk()->assertJsonPath('data.id', $id);
    $this->putJson("/api/v1/doctor/chambers/{$id}", mobChamber(['fee' => 400]))->assertOk();
    expect(Chamber::query()->findOrFail($id)->fee)->toBe(400);

    $this->patchJson("/api/v1/doctor/chambers/{$id}/active", ['active' => false])->assertOk();
    expect(Chamber::query()->findOrFail($id)->is_active)->toBeFalse();

    $this->postJson('/api/v1/doctor/chambers', mobChamber(['area' => 'missing']))->assertUnprocessable()->assertJsonValidationErrors('area');

    $other = Chamber::factory()->create();
    $this->getJson("/api/v1/doctor/chambers/{$other->id}")->assertNotFound();

    Appointment::factory()->create(['chamber_id' => $existing->id]);
    $this->deleteJson("/api/v1/doctor/chambers/{$existing->id}")->assertUnprocessable();
    $this->deleteJson("/api/v1/doctor/chambers/{$id}")->assertNoContent();
    expect(Chamber::query()->whereKey($id)->exists())->toBeFalse();
});

it('manages assistants and their permissions over the api', function (): void {
    [$user, $doctor, $chamber] = mobDoctor();
    $this->actingAs($user);

    $this->getJson('/api/v1/doctor/assistants/permissions')->assertOk()->assertJsonPath('data', AssistantPermission::values());

    $id = $this->postJson('/api/v1/doctor/assistants', [
        'name' => 'Sabbir',
        'email' => 'sabbir@example.com',
        'phone' => '01512345678',
        'password' => 'secret-pass',
        'chamber_ids' => [$chamber->id],
        'permissions' => ['appointments.view'],
    ])->assertCreated()->json('data.id');

    $this->getJson('/api/v1/doctor/assistants')->assertOk()->assertJsonCount(1, 'data');

    $this->putJson("/api/v1/doctor/assistants/{$id}", [
        'name' => 'Sabbir H',
        'email' => 'sabbir@example.com',
        'phone' => '01512345678',
        'chamber_ids' => [$chamber->id],
        'permissions' => ['appointments.view', 'appointments.book'],
    ])->assertOk();

    expect(Assistant::query()->findOrFail($id)->permissions)->toBe(['appointments.view', 'appointments.book']);

    $other = Chamber::factory()->create();
    $this->postJson('/api/v1/doctor/assistants', [
        'name' => 'Intruder', 'email' => 'x@example.com', 'phone' => '01512345679', 'password' => 'secret-pass', 'chamber_ids' => [$other->id],
    ])->assertUnprocessable()->assertJsonValidationErrors('chamber_ids');

    $this->deleteJson("/api/v1/doctor/assistants/{$id}")->assertNoContent();
    expect(User::query()->where('email', 'sabbir@example.com')->exists())->toBeFalse();
});

it('keeps profile, chambers and assistants to doctors', function (): void {
    [, $doctor, $chamber] = mobDoctor();
    $this->actingAs(mobAssistant($doctor, $chamber));

    $this->getJson('/api/v1/doctor/profile')->assertForbidden();
    $this->getJson('/api/v1/doctor/chambers')->assertForbidden();
    $this->getJson('/api/v1/doctor/assistants')->assertForbidden();
});

it('lists a patient visits on the patient profile', function (): void {
    [$user, $doctor, $chamber] = mobDoctor();
    $patient = sharedPatient($doctor, ['name' => 'Rahima Begum', 'phone' => '01711223344', 'gender' => 'female']);

    Appointment::factory()->create(['doctor_id' => $doctor->id, 'chamber_id' => $chamber->id, 'patient_name' => 'Rahima Begum', 'patient_phone' => '01711223344']);
    Appointment::factory()->create(['doctor_id' => $doctor->id, 'chamber_id' => $chamber->id, 'patient_name' => 'Someone Else', 'patient_phone' => '01711223344']);
    Appointment::factory()->create(['patient_name' => 'Rahima Begum', 'patient_phone' => '01711223344']);

    $this->actingAs($user)->getJson("/api/v1/doctor/rx/patients/{$patient->id}")
        ->assertOk()
        ->assertJsonCount(1, 'data.appointments')
        ->assertJsonPath('data.appointments.0.patient_name', 'Rahima Begum');

    $this->actingAs(mobAssistant($doctor, $chamber, ['prescriptions.draft']))
        ->getJson("/api/v1/doctor/rx/patients/{$patient->id}")
        ->assertOk()
        ->assertJsonCount(0, 'data.appointments');
});

it('registers and removes push device tokens', function (): void {
    [$user] = mobDoctor();
    $this->actingAs($user);

    $this->postJson('/api/v1/me/devices', ['token' => 'fcm-token-1', 'platform' => 'android', 'name' => 'Pixel'])->assertCreated();
    $this->postJson('/api/v1/me/devices', ['token' => 'fcm-token-1', 'platform' => 'android'])->assertOk();
    $this->postJson('/api/v1/me/devices', ['token' => 'fcm-token-2', 'platform' => 'windows'])->assertUnprocessable();

    expect(DeviceToken::query()->where('user_id', $user->id)->count())->toBe(1);

    $other = User::factory()->create();
    $this->actingAs($other)->postJson('/api/v1/me/devices', ['token' => 'fcm-token-1', 'platform' => 'ios'])->assertOk();
    expect(DeviceToken::query()->where('token', 'fcm-token-1')->value('user_id'))->toBe($other->id);

    $this->actingAs($user)->deleteJson('/api/v1/me/devices', ['token' => 'fcm-token-1'])->assertNoContent();
    expect(DeviceToken::query()->count())->toBe(1);

    $this->actingAs($other)->deleteJson('/api/v1/me/devices', ['token' => 'fcm-token-1'])->assertNoContent();
    expect(DeviceToken::query()->count())->toBe(0);

    auth()->forgetGuards();
    $this->postJson('/api/v1/me/devices', ['token' => 'x', 'platform' => 'ios'])->assertUnauthorized();
});
