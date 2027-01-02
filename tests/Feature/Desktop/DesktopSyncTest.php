<?php

use App\Modules\Appointments\Models\Appointment;
use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Chambers\Database\Factories\ChamberFactory;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Desktop\Models\Device;
use App\Modules\Desktop\Models\SyncChange;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Doctors\Support\DoctorScope;
use App\Modules\Prescriptions\Models\DoctorPatient;
use App\Modules\Prescriptions\Models\Prescription;
use App\Modules\Prescriptions\Models\RxTemplate;
use App\Modules\Prescriptions\Services\PatientService;
use App\Modules\Prescriptions\Support\RxDefaults;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

function desktopLogin($test, User $user, ?string $uid = null, string $password = 'password')
{
    return $test->postJson('/api/v1/desktop/login', [
        'email' => $user->email,
        'password' => $password,
        'device' => ['uid' => $uid ?? (string) Str::uuid(), 'name' => 'Clinic PC', 'platform' => 'linux', 'app_version' => '0.1.0'],
    ]);
}

function desktopDoctor(): array
{
    $user = User::factory()->create();
    $doctor = Doctor::factory()->create(['user_id' => $user->id]);
    $chamber = Chamber::factory()->create(['doctor_id' => $doctor->id, 'schedule' => ChamberFactory::schedule([], '09:00', '21:00')]);

    return [$user, $doctor, $chamber];
}

function desktopHeaders(string $token): array
{
    return ['Authorization' => "Bearer {$token}"];
}

function patientChange(string $uuid, array $overrides = []): array
{
    return [
        'type' => 'patient',
        'uuid' => $uuid,
        'operation' => 'upsert',
        'base_updated_at' => null,
        'data' => ['code' => 'P-ABCD-000001', 'name' => 'Rubel Hossain', 'phone' => '01711111111', 'age' => '30y', 'gender' => 'male', 'weight' => null, 'blood_group' => null, ...$overrides],
    ];
}

beforeEach(function (): void {
    $this->seed(CatalogSeeder::class);
});

it('registers a device and returns the profile needed for offline sign-in', function (): void {
    [$user, $doctor, $chamber] = desktopDoctor();

    $response = desktopLogin($this, $user)->assertCreated();

    $response->assertJsonPath('data.user.email', $user->email)
        ->assertJsonPath('data.doctor.id', $doctor->id)
        ->assertJsonPath('data.chambers.0.id', $chamber->id)
        ->assertJsonStructure(['data' => ['token', 'device' => ['id', 'uid', 'code'], 'cursor', 'head']]);

    expect($response->json('data.device.code'))->toMatch('/^[A-Z0-9]{4}$/')
        ->and(Device::query()->count())->toBe(1);
});

it('registers a device with a phone number instead of an email', function (): void {
    [$user] = desktopDoctor();
    $user->forceFill(['phone' => '01733344455'])->save();

    foreach (['01733344455', '+8801733344455'] as $phone) {
        $this->postJson('/api/v1/desktop/login', [
            'email' => $phone,
            'password' => 'password',
            'device' => ['uid' => (string) Str::uuid(), 'name' => 'Clinic PC'],
        ])->assertCreated()->assertJsonPath('data.user.email', $user->email)->assertJsonPath('data.user.phone', '01733344455');
    }
});

it('keeps the same device code when the same device signs in again', function (): void {
    [$user] = desktopDoctor();
    $uid = (string) Str::uuid();

    $first = desktopLogin($this, $user, $uid)->json('data');
    $second = desktopLogin($this, $user, $uid)->json('data');

    expect($second['device']['code'])->toBe($first['device']['code'])
        ->and($second['token'])->not->toBe($first['token'])
        ->and(Device::query()->count())->toBe(1);

    $this->getJson('/api/v1/desktop/profile', desktopHeaders($first['token']))->assertUnauthorized();
    $this->app['auth']->forgetGuards();
    $this->getJson('/api/v1/desktop/profile', desktopHeaders($second['token']))->assertOk();
});

it('rejects wrong passwords, non doctors and plain app tokens', function (): void {
    [$user] = desktopDoctor();
    $patient = User::factory()->role(UserRole::Patient)->create();

    desktopLogin($this, $user, null, 'wrong')->assertUnprocessable();
    desktopLogin($this, $patient)->assertUnprocessable();

    $plain = $user->createToken('mobile')->plainTextToken;
    $this->getJson('/api/v1/desktop/profile', desktopHeaders($plain))->assertForbidden();
    $this->app['auth']->forgetGuards();
    $this->getJson('/api/v1/desktop/profile')->assertUnauthorized();
});

it('serves reference datasets in pages', function (): void {
    [$user] = desktopDoctor();
    $token = desktopLogin($this, $user)->json('data.token');
    DB::table('advices')->insert(array_map(fn (int $i): array => ['en' => "Term {$i}", 'is_sanitized' => true], range(1, 5)));

    $first = $this->getJson('/api/v1/desktop/bootstrap/advices?limit=3', desktopHeaders($token))->assertOk();
    expect($first->json('data.rows'))->toHaveCount(3)->and($first->json('data.next_after'))->not->toBeNull();

    $second = $this->getJson('/api/v1/desktop/bootstrap/advices?limit=3&after='.$first->json('data.next_after'), desktopHeaders($token))->assertOk();
    expect($second->json('data.rows'))->toHaveCount(2)->and($second->json('data.next_after'))->toBeNull();

    $this->getJson('/api/v1/desktop/bootstrap/users', desktopHeaders($token))->assertNotFound();
});

it('lets a new computer download everything without using up the requests of the panel', function (): void {
    [$user] = desktopDoctor();
    $headers = desktopHeaders(desktopLogin($this, $user)->json('data.token'));

    foreach (range(1, 70) as $page) {
        $this->getJson('/api/v1/desktop/bootstrap/advices?limit=1', $headers)->assertOk();
    }

    $this->getJson('/api/v1/desktop/sync/pull', $headers)->assertOk();
    $this->getJson('/api/v1/desktop/profile', $headers)->assertOk()->assertHeader('X-RateLimit-Limit', 300)->assertHeader('X-RateLimit-Remaining', 299);
});

it('still limits how fast one person can download', function (): void {
    [$user] = desktopDoctor();
    $headers = desktopHeaders(desktopLogin($this, $user)->json('data.token'));

    $this->getJson('/api/v1/desktop/bootstrap/advices', $headers)->assertOk()->assertHeader('X-RateLimit-Limit', 300);
});

it('delivers existing and new online records through pull with a moving cursor', function (): void {
    [$user, $doctor, $chamber] = desktopDoctor();
    $token = desktopLogin($this, $user)->json('data.token');
    $headers = desktopHeaders($token);

    $appointment = Appointment::factory()->create(['doctor_id' => $doctor->id, 'chamber_id' => $chamber->id]);

    $pull = $this->getJson('/api/v1/desktop/sync/pull?cursor=0', $headers)->assertOk();
    $types = collect($pull->json('data.changes'))->pluck('type');

    expect($types)->toContain('appointment')
        ->and($pull->json('data.has_more'))->toBeFalse();

    $record = collect($pull->json('data.changes'))->firstWhere('uuid', $appointment->uuid);
    expect($record['data']['reference'])->toBe($appointment->reference)->and($record['operation'])->toBe('upsert');

    $cursor = $pull->json('data.cursor');
    $this->getJson("/api/v1/desktop/sync/pull?cursor={$cursor}", $headers)->assertJsonPath('data.changes', []);

    $appointment->update(['status' => 'confirmed']);
    $next = $this->getJson("/api/v1/desktop/sync/pull?cursor={$cursor}", $headers)->json('data.changes');

    expect($next)->toHaveCount(1)->and($next[0]['data']['status'])->toBe('confirmed');
});

it('paginates pull and reports remaining changes', function (): void {
    [$user, $doctor] = desktopDoctor();
    $token = desktopLogin($this, $user)->json('data.token');
    foreach (range(1, 5) as $i) {
        sharedPatient($doctor, ['code' => "PT-{$i}", 'name' => "Patient {$i}", 'gender' => 'male']);
    }

    $page = $this->getJson('/api/v1/desktop/sync/pull?cursor=0&limit=2', desktopHeaders($token))->assertOk();

    expect($page->json('data.changes'))->toHaveCount(2)->and($page->json('data.has_more'))->toBeTrue();
});

it('applies pushed patients, appointments and prescriptions in dependency order', function (): void {
    [$user, $doctor, $chamber] = desktopDoctor();
    $token = desktopLogin($this, $user)->json('data.token');
    $headers = desktopHeaders($token);
    [$patient, $appointment, $prescription] = [(string) Str::uuid(), (string) Str::uuid(), (string) Str::uuid()];

    $response = $this->postJson('/api/v1/desktop/sync/push', ['changes' => [
        patientChange($patient),
        ['type' => 'appointment', 'uuid' => $appointment, 'operation' => 'upsert', 'base_updated_at' => null, 'data' => [
            'reference' => 'AP-ABCD-000001', 'chamber_id' => $chamber->id, 'patient_name' => 'Rubel Hossain', 'patient_phone' => '01711111111',
            'patient_age' => 30, 'patient_gender' => 'male', 'date' => now()->toDateString(), 'serial' => 1, 'status' => 'confirmed', 'source' => 'desktop',
        ]],
        ['type' => 'prescription', 'uuid' => $prescription, 'operation' => 'upsert', 'base_updated_at' => null, 'data' => [
            'patient_uuid' => $patient, 'appointment_uuid' => $appointment, 'chamber_id' => $chamber->id, 'amends_uuid' => null,
            'number' => 'RX-ABCD-000001', 'status' => 'finalized', 'revision' => 1, 'lock_version' => 2, 'date' => now()->toDateString(),
            'content' => [...RxDefaults::content(), 'advices' => ['Rest']], 'finalized_at' => now()->toIso8601String(), 'void_reason' => null,
        ]],
    ]], $headers)->assertOk();

    expect(collect($response->json('data.results'))->pluck('status')->all())->toBe(['applied', 'applied', 'applied']);

    $saved = Prescription::query()->where('uuid', $prescription)->firstOrFail();

    expect($saved->number)->toBe('RX-ABCD-000001')
        ->and(DoctorPatient::query()->where('patient_id', $saved->patient_id)->value('uuid'))->toBe($patient)
        ->and($saved->appointment->uuid)->toBe($appointment)
        ->and(Appointment::query()->where('uuid', $appointment)->value('doctor_id'))->toBe($doctor->id);

    $deviceId = Device::query()->value('id');
    expect(SyncChange::query()->where('uuid', $prescription)->value('origin_device_id'))->toBe($deviceId);
});

it('rejects records that cannot be applied and keeps the batch going', function (): void {
    [$user, , $chamber] = desktopDoctor();
    $other = Chamber::factory()->create();
    $token = desktopLogin($this, $user)->json('data.token');

    $results = $this->postJson('/api/v1/desktop/sync/push', ['changes' => [
        patientChange((string) Str::uuid(), ['gender' => 'robot']),
        ['type' => 'prescription', 'uuid' => (string) Str::uuid(), 'operation' => 'upsert', 'data' => [
            'patient_uuid' => (string) Str::uuid(), 'status' => 'draft', 'revision' => 1, 'lock_version' => 1, 'date' => now()->toDateString(), 'content' => RxDefaults::content(),
        ]],
        ['type' => 'appointment', 'uuid' => (string) Str::uuid(), 'operation' => 'upsert', 'data' => [
            'reference' => 'AP-X-1', 'chamber_id' => $other->id, 'patient_name' => 'A', 'patient_phone' => '01711111111', 'patient_gender' => 'male', 'date' => now()->toDateString(), 'status' => 'pending',
        ]],
        ['type' => 'nonsense', 'uuid' => (string) Str::uuid(), 'operation' => 'upsert', 'data' => []],
        patientChange((string) Str::uuid(), ['code' => 'P-ABCD-000009']),
    ]], desktopHeaders($token))->assertOk()->json('data.results');

    expect(collect($results)->pluck('status')->all())->toBe(['rejected', 'rejected', 'rejected', 'rejected', 'applied']);
});

it('reassigns an appointment serial that collides with the server', function (): void {
    [$user, $doctor, $chamber] = desktopDoctor();
    $token = desktopLogin($this, $user)->json('data.token');
    $date = now()->addDay()->toDateString();
    Appointment::factory()->create(['doctor_id' => $doctor->id, 'chamber_id' => $chamber->id, 'date' => $date, 'serial' => 1]);

    $result = $this->postJson('/api/v1/desktop/sync/push', ['changes' => [
        ['type' => 'appointment', 'uuid' => (string) Str::uuid(), 'operation' => 'upsert', 'data' => [
            'reference' => 'AP-ABCD-000002', 'chamber_id' => $chamber->id, 'patient_name' => 'Late Booker', 'patient_phone' => '01722222222',
            'patient_gender' => 'female', 'date' => $date, 'serial' => 1, 'status' => 'confirmed',
        ]],
    ]], desktopHeaders($token))->json('data.results.0');

    expect($result['status'])->toBe('applied')->and($result['record']['serial'])->toBe(2);
});

it('lets the server win when the device edits a stale copy', function (): void {
    [$user, $doctor] = desktopDoctor();
    $token = desktopLogin($this, $user)->json('data.token');
    $headers = desktopHeaders($token);
    $patientUuid = (string) Str::uuid();

    $applied = $this->postJson('/api/v1/desktop/sync/push', ['changes' => [patientChange($patientUuid)]], $headers)->json('data.results.0.record');

    DoctorPatient::query()->where('uuid', $patientUuid)->firstOrFail()->patient->update(['name' => 'Renamed Online']);
    DoctorPatient::query()->where('uuid', $patientUuid)->firstOrFail()->touch();
    $this->travel(2)->minutes();

    $result = $this->postJson('/api/v1/desktop/sync/push', ['changes' => [
        [...patientChange($patientUuid, ['name' => 'Renamed Offline']), 'base_updated_at' => now()->subHour()->toIso8601String()],
    ]], $headers)->json('data.results.0');

    expect($result['status'])->toBe('conflict')->and($result['record']['name'])->toBe('Renamed Online')
        ->and($applied['uuid'])->toBe($patientUuid);

    $accepted = $this->postJson('/api/v1/desktop/sync/push', ['changes' => [
        [...patientChange($patientUuid, ['name' => 'Renamed Offline']), 'base_updated_at' => now()->addMinute()->toIso8601String()],
    ]], $headers)->json('data.results.0');

    expect($accepted['status'])->toBe('applied')->and(DoctorPatient::query()->where('uuid', $patientUuid)->firstOrFail()->patient->name)->toBe('Renamed Offline');
});

it('never lets a device reopen a prescription that is final on the server', function (): void {
    [$user, $doctor] = desktopDoctor();
    $token = desktopLogin($this, $user)->json('data.token');
    $patient = sharedPatient($doctor, ['uuid' => (string) Str::uuid(), 'code' => 'PT-1', 'name' => 'Old Patient', 'gender' => 'male']);
    $rx = Prescription::query()->create([
        'doctor_id' => $doctor->id, 'patient_id' => $patient->id, 'status' => 'finalized', 'number' => 'RX-000001', 'revision' => 1,
        'lock_version' => 3, 'date' => now()->toDateString(), 'content' => RxDefaults::content(), 'finalized_at' => now(),
    ]);

    $result = $this->postJson('/api/v1/desktop/sync/push', ['changes' => [
        ['type' => 'prescription', 'uuid' => $rx->uuid, 'operation' => 'upsert', 'base_updated_at' => $rx->updated_at->subDay()->toIso8601String(), 'data' => [
            'patient_uuid' => DoctorPatient::query()->where('patient_id', $patient->id)->value('uuid'), 'status' => 'draft', 'revision' => 1, 'lock_version' => 2, 'date' => now()->toDateString(), 'content' => RxDefaults::content(),
        ]],
    ]], desktopHeaders($token))->json('data.results.0');

    expect($result['status'])->toBe('conflict')->and($rx->refresh()->status->value)->toBe('finalized');
});

it('syncs the template group in both directions', function (): void {
    [$user, $doctor] = desktopDoctor();
    $headers = desktopHeaders(desktopLogin($this, $user)->json('data.token'));
    $uuid = (string) Str::uuid();

    $this->postJson('/api/v1/desktop/sync/push', ['changes' => [
        ['type' => 'rx_template', 'uuid' => $uuid, 'operation' => 'upsert', 'data' => ['name' => 'Fever', 'group' => ' Medicine ', 'content' => RxDefaults::content()]],
    ]], $headers)->assertJsonPath('data.results.0.status', 'applied');

    $template = RxTemplate::query()->where('uuid', $uuid)->firstOrFail();
    expect($template->group_name)->toBe('Medicine');

    $template->update(['group_name' => 'Paediatrics']);
    $pulled = collect($this->getJson('/api/v1/desktop/sync/pull?cursor=0', $headers)->json('data.changes'))->where('uuid', $uuid)->last();
    expect($pulled['data']['group'])->toBe('Paediatrics')->and($pulled['data']['name'])->toBe('Fever');

    $this->postJson('/api/v1/desktop/sync/push', ['changes' => [
        ['type' => 'rx_template', 'uuid' => $uuid, 'operation' => 'upsert', 'data' => ['name' => 'Fever', 'content' => RxDefaults::content()]],
    ]], $headers)->assertJsonPath('data.results.0.status', 'applied');
    expect($template->refresh()->group_name)->toBeNull();
});

it('keeps the old devices address working', function (): void {
    [$user] = desktopDoctor();

    $this->actingAs($user)->get('/dashboard/devices')->assertRedirect('/dashboard/settings/devices');
});

it('only allows deleting templates', function (): void {
    [$user, $doctor] = desktopDoctor();
    $token = desktopLogin($this, $user)->json('data.token');
    $headers = desktopHeaders($token);
    $templateUuid = (string) Str::uuid();

    $this->postJson('/api/v1/desktop/sync/push', ['changes' => [
        ['type' => 'rx_template', 'uuid' => $templateUuid, 'operation' => 'upsert', 'data' => ['name' => 'Fever', 'content' => RxDefaults::content()]],
    ]], $headers)->assertJsonPath('data.results.0.status', 'applied');

    $this->postJson('/api/v1/desktop/sync/push', ['changes' => [
        ['type' => 'rx_template', 'uuid' => $templateUuid, 'operation' => 'delete'],
        ['type' => 'patient', 'uuid' => (string) Str::uuid(), 'operation' => 'delete'],
    ]], $headers)->assertJsonPath('data.results.0.status', 'applied')->assertJsonPath('data.results.1.status', 'rejected');

    $pull = $this->getJson('/api/v1/desktop/sync/pull?cursor=0', $headers)->json('data.changes');
    expect(collect($pull)->firstWhere('uuid', $templateUuid)['operation'])->toBe('delete');
});

it('sends online deletes to the device and never lets a push bring the record back', function (): void {
    [$user, $doctor] = desktopDoctor();
    $headers = desktopHeaders(desktopLogin($this, $user)->json('data.token'));
    $patient = sharedPatient($doctor, ['name' => 'Rubel Hossain', 'phone' => '01711111111']);
    $prescription = Prescription::query()->create(['doctor_id' => $doctor->id, 'patient_id' => $patient->id, 'status' => 'draft', 'date' => now()->toDateString(), 'content' => []]);
    $patientUuid = DoctorPatient::query()->sole()->uuid;

    app(PatientService::class)->delete(new DoctorScope($doctor->id), $patient->id);

    $changes = collect($this->getJson('/api/v1/desktop/sync/pull?cursor=0', $headers)->assertOk()->json('data.changes'));
    expect($changes->pluck('operation', 'uuid')->only([$patientUuid, $prescription->uuid])->all())
        ->toEqual([$patientUuid => 'delete', $prescription->uuid => 'delete']);

    $results = $this->postJson('/api/v1/desktop/sync/push', ['changes' => [
        patientChange($patientUuid),
        ['type' => 'prescription', 'uuid' => $prescription->uuid, 'operation' => 'upsert', 'data' => [
            'patient_uuid' => $patientUuid, 'status' => 'draft', 'revision' => 1, 'lock_version' => 1, 'date' => now()->toDateString(), 'content' => RxDefaults::content(),
        ]],
    ]], $headers)->assertOk()->json('data.results');

    expect(array_column($results, 'status'))->toBe(['rejected', 'rejected'])
        ->and(array_unique(array_column($results, 'message')))->toBe(['This record was deleted online.'])
        ->and(DoctorPatient::query()->count())->toBe(0)
        ->and(Prescription::query()->count())->toBe(0);
});

it('records device status so the online dashboard can show what is unsynced', function (): void {
    [$user, $doctor] = desktopDoctor();
    $login = desktopLogin($this, $user)->json('data');
    sharedPatient($doctor, ['code' => 'PT-9', 'name' => 'Online Patient', 'gender' => 'female']);

    $this->postJson('/api/v1/desktop/sync/status', ['pending' => ['appointment' => 3, 'prescription' => 1], 'failed' => 2, 'app_version' => '0.1.0'], desktopHeaders($login['token']))
        ->assertOk()->assertJsonPath('data.pending_pull', 1);

    $device = Device::query()->firstOrFail();
    expect($device->pending)->toBe(['appointment' => 3, 'prescription' => 1])->and($device->failed_count)->toBe(2);

    $this->actingAs($user)->get('/dashboard/settings/devices')->assertInertia(fn ($page) => $page
        ->component('Dashboard/Devices/Index')
        ->where('devices.0.pending_push', 4)
        ->where('devices.0.pending_pull', 1)
        ->where('devices.0.failed', 2));
});

it('revokes a device from the dashboard and from the device itself', function (): void {
    [$user] = desktopDoctor();
    $login = desktopLogin($this, $user)->json('data');
    $device = Device::query()->firstOrFail();

    $this->actingAs($user)->delete("/dashboard/settings/devices/{$device->id}")->assertRedirect();

    expect($device->refresh()->isRevoked())->toBeTrue();
    $this->app['auth']->forgetGuards();
    $this->getJson('/api/v1/desktop/sync/pull', desktopHeaders($login['token']))->assertUnauthorized();

    $again = desktopLogin($this, $user, $device->uid)->json('data');
    $this->postJson('/api/v1/desktop/logout', [], desktopHeaders($again['token']))->assertOk();
    expect($device->refresh()->isRevoked())->toBeTrue();
});

it('hides other doctors devices', function (): void {
    [$user] = desktopDoctor();
    [$other] = desktopDoctor();
    desktopLogin($this, $user);
    $device = Device::query()->firstOrFail();

    $this->actingAs($other)->delete("/dashboard/settings/devices/{$device->id}")->assertNotFound();
});
