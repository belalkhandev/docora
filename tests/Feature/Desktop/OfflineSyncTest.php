<?php

use App\Modules\Appointments\Models\Appointment;
use App\Modules\Assistants\Models\Assistant;
use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Chambers\Database\Factories\ChamberFactory;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Desktop\Models\Device;
use App\Modules\Desktop\Models\SyncChange;
use App\Modules\Desktop\Services\SyncFeed;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Doctors\Support\DoctorScope;
use App\Modules\Prescriptions\Data\GenericInputData;
use App\Modules\Prescriptions\Data\VitalsInputData;
use App\Modules\Prescriptions\Models\DoctorPatient;
use App\Modules\Prescriptions\Models\Drug;
use App\Modules\Prescriptions\Models\DrugGeneric;
use App\Modules\Prescriptions\Models\PatientVital;
use App\Modules\Prescriptions\Models\Prescription;
use App\Modules\Prescriptions\Models\RxDosageDefault;
use App\Modules\Prescriptions\Models\RxTemplate;
use App\Modules\Prescriptions\Services\DrugAdminService;
use App\Modules\Prescriptions\Services\GenericAdminService;
use App\Modules\Prescriptions\Services\PatientService;
use App\Modules\Prescriptions\Services\PatientVitalService;
use App\Modules\Prescriptions\Support\RxDefaults;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

beforeEach(function (): void {
    $this->seed(CatalogSeeder::class);
    $this->user = User::factory()->create();
    $this->doctor = Doctor::factory()->create(['user_id' => $this->user->id]);
    $this->chamber = offlineChamber($this->doctor);
});

function offlineChamber(Doctor $doctor): Chamber
{
    return Chamber::factory()->create(['doctor_id' => $doctor->id, 'schedule' => ChamberFactory::schedule([], '09:00', '21:00')]);
}

/** @return array{headers: array<string, string>, device: Device} */
function offlinePhone($test, User $user): array
{
    $headers = ['Authorization' => 'Bearer '.$user->createToken('Docora app')->plainTextToken];
    app('auth')->forgetGuards();
    $id = $test->postJson('/api/v1/desktop/devices', ['device' => ['uid' => (string) Str::uuid(), 'name' => 'Phone', 'platform' => 'android']], $headers)->assertCreated()->json('data.device.id');

    return ['headers' => $headers, 'device' => Device::query()->findOrFail($id)];
}

function offlineAssistant(Doctor $doctor, array $chambers, array $permissions): User
{
    $user = User::factory()->role(UserRole::Assistant)->create();
    Assistant::query()->create(['doctor_id' => $doctor->id, 'user_id' => $user->id, 'permissions' => $permissions])
        ->chambers()->sync(array_map(fn (Chamber $chamber): int => $chamber->id, $chambers));

    return $user;
}

function offlinePull($test, array $phone, int $cursor = 0): array
{
    app('auth')->forgetGuards();

    return $test->getJson("/api/v1/desktop/sync/pull?limit=500&cursor={$cursor}", $phone['headers'])->assertOk()->json('data');
}

function offlinePush($test, array $phone, array ...$changes): array
{
    app('auth')->forgetGuards();

    return $test->postJson('/api/v1/desktop/sync/push', ['changes' => $changes], $phone['headers'])->assertOk()->json('data.results');
}

function offlineChange(string $type, array $data, array $overrides = []): array
{
    return ['id' => (string) Str::uuid(), 'type' => $type, 'uuid' => (string) Str::uuid(), 'operation' => 'upsert', 'updated_at' => now()->toIso8601String(), 'data' => $data, ...$overrides];
}

function offlinePatient(array $overrides = []): array
{
    return ['code' => 'P-'.Str::upper(Str::random(8)), 'name' => 'Rahela Khatun', 'phone' => '01711223344', 'age' => '40y', 'gender' => 'female', ...$overrides];
}

function offlineVisit(Chamber $chamber, array $overrides = []): array
{
    return ['reference' => 'AP-'.Str::upper(Str::random(8)), 'chamber_id' => $chamber->id, 'patient_name' => 'Rahela Khatun', 'patient_phone' => '01711223344', 'patient_age' => 40, 'patient_gender' => 'female', 'date' => now()->toDateString(), 'status' => 'confirmed', ...$overrides];
}

function offlineRx(Chamber $chamber, array $overrides = []): array
{
    return ['chamber_id' => $chamber->id, 'status' => 'draft', 'revision' => 1, 'lock_version' => 1, 'date' => now()->toDateString(), 'content' => [...RxDefaults::content(), 'advices' => ['Rest']], ...$overrides];
}

function offlineSavedRx(Doctor $doctor): Prescription
{
    $patient = sharedPatient($doctor, ['name' => 'Rahela Khatun', 'phone' => '01711223344', 'gender' => 'female']);

    return Prescription::query()->create(['doctor_id' => $doctor->id, 'patient_id' => $patient->id, 'status' => 'finalized', 'number' => 'RX-000001', 'revision' => 1, 'lock_version' => 3, 'date' => now()->toDateString(), 'content' => [...RxDefaults::content(), 'advices' => ['Rest']], 'finalized_at' => now()]);
}

it('sets up a signed-in phone on its own sign-in, and removing it signs the phone out', function (): void {
    $phone = offlinePhone($this, $this->user);

    expect($phone['device']->code)->toMatch('/^[A-Z0-9]{4}$/')->and(offlinePull($this, $phone)['changes'])->not->toBeEmpty();
    $this->getJson('/api/v1/auth/me', $phone['headers'])->assertOk();

    $this->actingAs($this->user)->delete("/dashboard/settings/devices/{$phone['device']->id}")->assertRedirect();

    $this->app['auth']->forgetGuards();
    $this->getJson('/api/v1/auth/me', $phone['headers'])->assertUnauthorized();
});

it('lists the devices of assistants for the doctor, who can remove them', function (): void {
    $assistant = offlineAssistant($this->doctor, [$this->chamber], ['appointments.view']);
    $device = offlinePhone($this, $assistant)['device'];

    $this->app['auth']->forgetGuards();
    $this->actingAs($this->user)->get('/dashboard/settings/devices')->assertInertia(fn ($page) => $page->has('devices', 1)->where('devices.0.used_by', $assistant->name));
    $this->actingAs($this->user)->delete("/dashboard/settings/devices/{$device->id}")->assertRedirect();

    expect($device->refresh()->isRevoked())->toBeTrue();
});

it('sends an assistant only what they may see, and starts over when that changes', function (): void {
    $other = offlineChamber($this->doctor);
    $assistant = offlineAssistant($this->doctor, [$this->chamber], ['appointments.view']);
    $mine = Appointment::factory()->create(['doctor_id' => $this->doctor->id, 'chamber_id' => $this->chamber->id]);
    $hidden = Appointment::factory()->create(['doctor_id' => $this->doctor->id, 'chamber_id' => $other->id]);
    $prescription = offlineSavedRx($this->doctor);
    $phone = offlinePhone($this, $assistant);

    $pull = offlinePull($this, $phone);
    $withData = collect($pull['changes'])->whereNotNull('data')->pluck('uuid');

    expect($withData)->toContain($mine->uuid)->not->toContain($hidden->uuid)->not->toContain($prescription->uuid)
        ->and(offlinePull($this, $phone, $pull['cursor'])['reset'])->toBeFalse();

    Assistant::query()->sole()->chambers()->sync([$other->id]);

    expect(offlinePull($this, $phone, $pull['cursor']))->toMatchArray(['reset' => true, 'cursor' => 0, 'changes' => []])
        ->and(collect(offlinePull($this, $phone)['changes'])->whereNotNull('data')->pluck('uuid'))->toContain($hidden->uuid)->not->toContain($mine->uuid);

    $this->getJson('/api/v1/desktop/bootstrap/drugs', $phone['headers'])->assertForbidden();
});

it('refuses what an assistant may not do online', function (): void {
    $other = offlineChamber($this->doctor);
    $viewer = offlinePhone($this, offlineAssistant($this->doctor, [$this->chamber], ['appointments.view']));
    $writer = offlinePhone($this, offlineAssistant($this->doctor, [$this->chamber], ['appointments.view', 'appointments.book', 'prescriptions.draft']));
    sharedPatient($this->doctor, ['name' => 'Rahela Khatun', 'phone' => '01711223344']);
    $uuid = DoctorPatient::query()->sole()->uuid;

    $refused = [
        ...offlinePush($this, $viewer,
            offlineChange('patient', offlinePatient(['name' => 'New Person'])),
            offlineChange('appointment', offlineVisit($this->chamber)),
            offlineChange('prescription', offlineRx($this->chamber, ['patient_uuid' => $uuid])),
        ),
        ...offlinePush($this, $writer,
            offlineChange('prescription', offlineRx($this->chamber, ['patient_uuid' => $uuid, 'status' => 'finalized'])),
            offlineChange('prescription', offlineRx($other, ['patient_uuid' => $uuid])),
            offlineChange('appointment', offlineVisit($this->chamber, ['status' => 'confirmed'])),
            offlineChange('appointment', offlineVisit($other, ['status' => 'pending'])),
            offlineChange('rx_template', ['name' => 'Fever', 'content' => RxDefaults::content()]),
        ),
    ];

    expect(array_column($refused, 'code'))->toBe(array_fill(0, 8, 'not_allowed'));

    $allowed = offlinePush($this, $writer,
        offlineChange('appointment', offlineVisit($this->chamber, ['status' => 'pending'])),
        offlineChange('prescription', offlineRx($this->chamber, ['patient_uuid' => $uuid, 'submitted_at' => now()->toIso8601String()])),
    );

    expect(array_column($allowed, 'status'))->toBe(['applied', 'applied'])
        ->and(Prescription::query()->sole()->submitted_at)->not->toBeNull();
});

it('saves an offline prescription by the online rules', function (): void {
    $phone = offlinePhone($this, $this->user);
    $visit = offlineChange('appointment', offlineVisit($this->chamber));
    $number = "RX-{$phone['device']->code}-000001";
    $rx = offlineChange('prescription', offlineRx($this->chamber, ['appointment_uuid' => $visit['uuid'], 'status' => 'finalized', 'number' => $number]));

    $results = offlinePush($this, $phone, $visit, $rx);

    expect(array_column($results, 'status'))->toBe(['applied', 'applied'])
        ->and($results[0]['record']['serial'])->toBe(1)
        ->and(Appointment::query()->sole()->status->value)->toBe('completed')
        ->and(Prescription::query()->sole()->created_by_user_id)->toBe($this->user->id)
        ->and($results[1]['record']['number'])->toBe($number);

    $edit = offlineChange('prescription', offlineRx($this->chamber, ['appointment_uuid' => $visit['uuid'], 'status' => 'finalized', 'number' => 'RX-CHANGED']), ['uuid' => $rx['uuid'], 'base_version' => $results[1]['version']]);

    expect(offlinePush($this, $phone, $edit)[0]['record'])->toMatchArray(['number' => $number, 'lock_version' => 2]);

    $bad = offlinePush($this, $phone,
        offlineChange('prescription', offlineRx($this->chamber, ['appointment_uuid' => $visit['uuid'], 'status' => 'finalized', 'content' => RxDefaults::content()])),
        offlineChange('prescription', offlineRx($this->chamber, ['appointment_uuid' => $visit['uuid'], 'content' => [...RxDefaults::content(), 'advices' => [str_repeat('x', 301)]]])),
    );

    expect(array_column($bad, 'code'))->toBe(['invalid', 'invalid'])->and(array_keys($bad[1]['errors']))->toBe(['content.advices.0']);
});

it('accepts a same-day edit that arrives days later, but not an edit made on a later day', function (): void {
    $this->travelTo(now()->setTime(11, 0));
    $phone = offlinePhone($this, $this->user);
    $prescription = offlineSavedRx($this->doctor);
    $version = SyncChange::query()->where('uuid', $prescription->uuid)->max('id');
    $data = offlineRx($this->chamber, ['patient_uuid' => DoctorPatient::query()->sole()->uuid, 'status' => 'finalized', 'content' => [...RxDefaults::content(), 'advices' => ['Drink water']]]);
    $sameDay = offlineChange('prescription', $data, ['uuid' => $prescription->uuid, 'base_version' => $version]);

    $this->travel(2)->days();
    $accepted = offlinePush($this, $phone, $sameDay)[0];
    $late = offlinePush($this, $phone, offlineChange('prescription', $data, ['uuid' => $prescription->uuid, 'base_version' => $accepted['version']]))[0];

    expect($accepted['status'])->toBe('applied')
        ->and($late['code'])->toBe('locked')
        ->and($late['record']['content']['advices'])->toBe(['Drink water']);
});

it('never puts a draft over a saved prescription, even without a base version', function (): void {
    $phone = offlinePhone($this, $this->user);
    $prescription = offlineSavedRx($this->doctor);

    $result = offlinePush($this, $phone, offlineChange('prescription', offlineRx($this->chamber, ['patient_uuid' => DoctorPatient::query()->sole()->uuid]), ['id' => null, 'uuid' => $prescription->uuid]))[0];

    expect($result['status'])->toBe('conflict')->and($prescription->refresh()->status->value)->toBe('finalized');
});

it('joins a patient added offline with the same person already online, and keeps every allergy', function (): void {
    $phone = offlinePhone($this, $this->user);
    $online = sharedPatient($this->doctor, ['name' => 'Rahela Khatun', 'phone' => '01711223344', 'allergies' => ['Penicillin']]);
    DoctorPatient::query()->sole()->update(['city' => 'Sirajganj']);
    $added = offlineChange('patient', offlinePatient(['allergies' => ['Sulfa'], 'city' => 'Dhaka', 'weight' => '62']));
    $rx = offlineChange('prescription', offlineRx($this->chamber, ['patient_uuid' => $added['uuid']]));

    $results = offlinePush($this, $phone, $added, $rx);
    $link = DoctorPatient::query()->sole();

    expect($results[0])->toMatchArray(['status' => 'applied', 'merged' => true])
        ->and($results[0]['record']['uuid'])->toBe($link->uuid)
        ->and($link->allergies)->toBe(['Penicillin', 'Sulfa'])
        ->and($link->only(['city', 'weight']))->toBe(['city' => 'Sirajganj', 'weight' => '62'])
        ->and($results[1]['status'])->toBe('applied')
        ->and(Prescription::query()->sole()->patient_id)->toBe($online->id);
});

it('refuses work for a patient deleted online and says so', function (): void {
    $phone = offlinePhone($this, $this->user);
    $patient = sharedPatient($this->doctor, ['name' => 'Rahela Khatun', 'phone' => '01711223344']);
    $uuid = DoctorPatient::query()->sole()->uuid;
    app(PatientService::class)->delete(new DoctorScope($this->doctor->id), $patient->id);

    $results = offlinePush($this, $phone,
        offlineChange('prescription', offlineRx($this->chamber, ['patient_uuid' => $uuid])),
        offlineChange('vital', ['patient_uuid' => $uuid, 'vitals' => ['pulse' => '80']]),
        offlineChange('prescription', offlineRx($this->chamber, ['patient_uuid' => (string) Str::uuid()])),
    );

    expect(array_column($results, 'code'))->toBe(['patient_deleted', 'patient_deleted', 'missing']);
});

it('notices two edits in the same second, and lets the person keep theirs', function (): void {
    $this->freezeSecond();
    $phone = offlinePhone($this, $this->user);
    sharedPatient($this->doctor, ['name' => 'Rahela Khatun', 'phone' => '01711223344']);
    $held = collect(offlinePull($this, $phone)['changes'])->firstWhere('type', 'patient');
    DoctorPatient::query()->sole()->update(['city' => 'Bogura']);

    $mine = offlineChange('patient', offlinePatient(['city' => 'Sirajganj']), ['uuid' => $held['uuid'], 'base_version' => $held['version']]);
    $conflict = offlinePush($this, $phone, $mine)[0];

    expect($conflict['status'])->toBe('conflict')->and($conflict['record']['city'])->toBe('Bogura');

    $kept = offlinePush($this, $phone, [...$mine, 'id' => (string) Str::uuid(), 'base_version' => $conflict['version']])[0];

    expect($kept['status'])->toBe('applied')->and(DoctorPatient::query()->sole()->city)->toBe('Sirajganj');
});

it('applies a change once when its answer was lost and it is sent again', function (): void {
    $phone = offlinePhone($this, $this->user);
    $added = offlineChange('patient', offlinePatient(['city' => 'Sirajganj']));
    $first = offlinePush($this, $phone, $added)[0];
    DoctorPatient::query()->sole()->update(['city' => 'Changed online']);

    $again = offlinePush($this, $phone, $added)[0];

    expect($again)->toMatchArray(['status' => 'applied', 'repeated' => true, 'version' => $first['version']])
        ->and($again['record']['city'])->toBe('Changed online')
        ->and(DoctorPatient::query()->sole()->city)->toBe('Changed online');
});

it('tries a refused change again when what it needed has arrived', function (): void {
    $phone = offlinePhone($this, $this->user);
    $patient = offlineChange('patient', offlinePatient());
    $vital = offlineChange('vital', ['patient_uuid' => $patient['uuid'], 'vitals' => ['pulse' => '80']]);

    expect(offlinePush($this, $phone, $vital)[0]['code'])->toBe('missing')
        ->and(array_column(offlinePush($this, $phone, $patient, $vital), 'status'))->toBe(['applied', 'applied'])
        ->and(PatientVital::query()->count())->toBe(1);
});

it('keeps saving the rest when one record breaks', function (): void {
    $phone = offlinePhone($this, $this->user);
    RxTemplate::saving(fn () => throw new RuntimeException('broken'));

    $results = offlinePush($this, $phone, offlineChange('rx_template', ['name' => 'Fever', 'content' => RxDefaults::content()]), offlineChange('patient', offlinePatient()));

    expect(array_column($results, 'status'))->toBe(['failed', 'applied']);
});

it('stops in front of a save that is still in progress, so the device never skips it', function (): void {
    $device = offlinePhone($this, $this->user)['device'];
    $cursor = app(SyncFeed::class)->head($this->doctor->id);
    $main = DB::getDefaultConnection();
    config(['database.connections.reader' => [...config("database.connections.{$main}"), 'database' => DB::connection()->getDatabaseName()]]);
    $reader = DB::connection('reader');
    $row = fn (): array => ['doctor_id' => $this->doctor->id, 'syncable_type' => 'patient', 'syncable_id' => 1, 'uuid' => (string) Str::uuid(), 'operation' => 'upsert', 'created_at' => now()];

    // The test's own transaction is the slow save. The other connection starts later and finishes first.
    $slow = DB::table('sync_changes')->insertGetId($row());
    $reader->statement('SET FOREIGN_KEY_CHECKS = 0');
    $fast = $reader->table('sync_changes')->insertGetId($row());

    try {
        DB::setDefaultConnection('reader');
        $page = app(SyncFeed::class)->after($device, $cursor, 200);
    } finally {
        DB::setDefaultConnection($main);
        $reader->table('sync_changes')->where('id', $fast)->delete();
        $reader->disconnect();
    }

    expect($fast)->toBeGreaterThan($slow)->and($page['changes'])->toBeEmpty()->and($page['has_more'])->toBeFalse();
});

it('syncs vitals both ways without an old weight replacing a newer one', function (): void {
    $phone = offlinePhone($this, $this->user);
    $patient = sharedPatient($this->doctor, ['name' => 'Rahela Khatun', 'phone' => '01711223344']);
    $uuid = DoctorPatient::query()->sole()->uuid;
    app(PatientVitalService::class)->record(new DoctorScope($this->doctor->id), $patient->id, VitalsInputData::from(['weight' => '70']));
    $older = offlineChange('vital', ['patient_uuid' => $uuid, 'recorded_at' => now()->subDay()->toIso8601String(), 'vitals' => ['bp' => '120/80', 'weight' => '65']]);

    $result = offlinePush($this, $phone, $older)[0];
    $bad = offlinePush($this, $phone, offlineChange('vital', ['patient_uuid' => $uuid, 'vitals' => ['pulse' => '900']]))[0];

    expect($result['record']['vitals'])->toMatchArray(['bp' => '120/80', 'weight' => '65'])
        ->and(DoctorPatient::query()->sole()->weight)->toBe('70')
        ->and($bad['code'])->toBe('invalid')
        ->and(collect(offlinePull($this, $phone)['changes'])->where('type', 'vital')->whereNotNull('data'))->toHaveCount(2);

    offlinePush($this, $phone, offlineChange('vital', [], ['uuid' => $older['uuid'], 'operation' => 'delete', 'base_version' => $result['version']]));

    expect(PatientVital::query()->count())->toBe(1);
});

it('syncs the doses a doctor saved, one for each medicine and age group', function (): void {
    $phone = offlinePhone($this, $this->user);
    $dose = fn (string $frequency): array => offlineChange('dosage_default', ['medicine_name' => 'Napa 500 mg', 'age_band' => 'adult', 'steps' => [['frequency' => $frequency, 'instruction' => '', 'duration' => '5 days']]]);

    $results = offlinePush($this, $phone, $dose('1+0+1'), $dose('1+1+1'));

    expect(array_column($results, 'status'))->toBe(['applied', 'applied'])
        ->and(RxDosageDefault::query()->sole()->steps[0]['frequency'])->toBe('1+1+1')
        ->and($results[1]['record']['match_key'])->not->toBeEmpty();
});

it('tells phones about changed medicines, and the older desktop app nothing it does not know', function (): void {
    $generic = DrugGeneric::query()->create(['name' => 'Testocillin', 'classes' => ['Antibiotic'], 'sections' => []]);
    $drug = Drug::query()->create(['brand' => 'Testmox', 'generic' => 'Testocillin', 'form' => 'Capsule', 'strength' => '500 mg', 'classes' => ['Antibiotic'], 'is_sanitized' => true, 'is_active' => true]);
    RxDosageDefault::query()->create(['doctor_id' => $this->doctor->id, 'match_key' => 'name|x', 'age_band' => 'adult', 'medicine_name' => 'X', 'steps' => []]);
    $phone = offlinePhone($this, $this->user);
    $cursor = offlinePull($this, $phone)['cursor'];

    app(GenericAdminService::class)->save($generic->id, GenericInputData::from(['name' => 'Testocillin', 'classes' => ['Penicillin'], 'sections' => []]));
    $changed = offlinePull($this, $phone, $cursor);

    expect($changed['changes'])->toHaveCount(1)
        ->and($changed['changes'][0]['data']['classes'])->toBe(['Penicillin'])
        ->and($changed['changes'][0]['data']['match_key'])->toStartWith('generic|testocillin|');

    app(DrugAdminService::class)->setActive($drug->id, false);
    expect(offlinePull($this, $phone, $changed['cursor'])['changes'][0])->toMatchArray(['uuid' => $drug->uuid, 'operation' => 'delete']);

    $token = $this->postJson('/api/v1/desktop/login', ['email' => $this->user->email, 'password' => 'password', 'device' => ['uid' => (string) Str::uuid(), 'name' => 'PC']])->json('data.token');
    $desktop = offlinePull($this, ['headers' => ['Authorization' => "Bearer {$token}"]]);

    expect(array_intersect(array_column($desktop['changes'], 'type'), ['vital', 'dosage_default', 'drug']))->toBeEmpty();
});

it('still accepts work done before the subscription ended', function (): void {
    $phone = offlinePhone($this, $this->user);
    $grace = (int) config('billing.grace_days');
    $before = offlineChange('patient', offlinePatient(), ['updated_at' => now()->subDays(3)->toIso8601String()]);
    $after = offlineChange('patient', offlinePatient(['name' => 'Someone Else']));
    $this->doctor->update(['prescriptions_until' => now()->subDays($grace + 2)]);

    $results = offlinePush($this, $phone, $before, $after);

    expect($results[0]['status'])->toBe('applied')->and($results[1]['code'])->toBe('subscription_required');

    $this->app['auth']->forgetGuards();
    $this->getJson('/api/v1/desktop/sync/pull', $phone['headers'])->assertForbidden();

    $this->doctor->update(['prescriptions_until' => now()->subDays($grace + 30)]);
    $this->app['auth']->forgetGuards();
    $this->postJson('/api/v1/desktop/sync/push', ['changes' => [$before]], $phone['headers'])->assertForbidden();
});

it('keeps two phones and the website in step when they change the same visit', function (): void {
    $doctorPhone = offlinePhone($this, $this->user);
    $assistantPhone = offlinePhone($this, offlineAssistant($this->doctor, [$this->chamber], ['appointments.view', 'appointments.book', 'appointments.status', 'patients.manage']));
    $online = Appointment::factory()->create(['doctor_id' => $this->doctor->id, 'chamber_id' => $this->chamber->id, 'date' => now()->toDateString(), 'serial' => 1, 'status' => 'confirmed', 'patient_name' => 'Online Patient', 'patient_phone' => '01799999999']);
    $byAssistant = offlineChange('appointment', offlineVisit($this->chamber, ['serial' => 1]));
    $byDoctor = offlineChange('appointment', offlineVisit($this->chamber, ['serial' => 1, 'status' => 'completed', 'patient_phone' => '+8801711223344']));
    $rx = offlineChange('prescription', offlineRx($this->chamber, ['appointment_uuid' => $byDoctor['uuid'], 'status' => 'finalized']));

    $first = offlinePush($this, $assistantPhone, $byAssistant)[0];
    $second = offlinePush($this, $doctorPhone, $byDoctor, $rx);
    $visit = Appointment::query()->whereKeyNot($online->id)->sole();

    expect($first['record']['serial'])->toBe(2)
        ->and($second[0])->toMatchArray(['status' => 'applied', 'merged' => true])
        ->and($second[0]['record'])->toMatchArray(['uuid' => $byAssistant['uuid'], 'serial' => 2, 'status' => 'completed'])
        ->and(Prescription::query()->sole()->appointment_id)->toBe($visit->id);

    $stale = offlinePush($this, $assistantPhone, offlineChange('appointment', offlineVisit($this->chamber, ['reference' => $visit->reference, 'status' => 'cancelled']), ['uuid' => $byAssistant['uuid'], 'base_version' => $first['version']]))[0];

    expect($stale['status'])->toBe('conflict')->and($stale['record']['status'])->toBe('completed');

    $seen = fn (array $phone): string => collect(offlinePull($this, $phone)['changes'])->firstWhere('uuid', $visit->uuid)['data']['status'];
    expect([$seen($doctorPhone), $seen($assistantPhone), $visit->refresh()->status->value])->toBe(['completed', 'completed', 'completed']);
});

it('gives a phone what it needs to print offline, and the ids the rest of the app uses', function (): void {
    $phone = offlinePhone($this, $this->user);
    $added = offlineChange('patient', offlinePatient());
    $rx = offlineChange('prescription', offlineRx($this->chamber, ['patient_uuid' => $added['uuid'], 'status' => 'finalized', 'number' => 'RX-TEST-000001', 'ref' => '7K4M9XQ2']));
    $results = offlinePush($this, $phone, $added, $rx);
    $prescription = Prescription::query()->sole();

    expect($results[0]['online_id'])->toBe($prescription->patient_id)
        ->and($results[1]['online_id'])->toBe($prescription->id)
        ->and($results[1]['record']['ref'])->toBe('7K4M9XQ2')
        ->and(collect(offlinePull($this, $phone)['changes'])->firstWhere('type', 'patient')['online_id'])->toBe($prescription->patient_id);

    $second = offlinePush($this, $phone, offlineChange('prescription', offlineRx($this->chamber, ['patient_uuid' => $added['uuid'], 'ref' => '7K4M9XQ2'])))[0];
    expect($second['status'])->toBe('applied')->and($second['record']['ref'])->not->toBe('7K4M9XQ2');

    $this->app['auth']->forgetGuards();
    $this->getJson('/api/v1/desktop/profile', $phone['headers'])->assertOk()
        ->assertJsonPath('data.pad.doctor.name', $this->doctor->fullName())
        ->assertJsonStructure(['data' => ['chambers' => [['schedule', 'slot_minutes', 'daily_limit']], 'pad' => ['doctor' => ['signature'], 'letterheads'], 'packs', 'medicine_organizations' => ['names', 'first']]]);
});

it('does not see what a phone did itself as a conflict', function (): void {
    $phone = offlinePhone($this, $this->user);
    $patient = offlineChange('patient', offlinePatient());
    $version = offlinePush($this, $phone, $patient)[0]['version'];
    $vital = offlineChange('vital', ['patient_uuid' => $patient['uuid'], 'vitals' => ['weight' => '61']]);
    $edit = fn (string $name): array => offlineChange('patient', offlinePatient(['code' => $patient['data']['code'], 'name' => $name]), ['uuid' => $patient['uuid'], 'base_version' => $version]);

    // The vital signs also changed the patient's weight, so the patient is newer than the phone knows.
    expect(array_column(offlinePush($this, $phone, $vital, $edit('Rahela Begum')), 'status'))->toBe(['applied', 'applied']);

    DoctorPatient::query()->sole()->update(['notes' => 'Changed on the website']);
    expect(offlinePush($this, $phone, $edit('Rahela Akter'))[0]['status'])->toBe('conflict');
});

it('tells a signed-out phone whether the device was removed or only the sign-in ended', function (): void {
    $phone = offlinePhone($this, $this->user);
    $removed = fn (): bool => $this->getJson('/api/v1/desktop/devices/'.$phone['device']->uid)->assertOk()->json('data.removed');

    $this->user->tokens()->delete();
    expect($removed())->toBeFalse();

    $phone['device']->update(['revoked_at' => now()]);
    expect($removed())->toBeTrue();
});
