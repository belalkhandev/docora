<?php

use App\Modules\Appointments\Models\Appointment;
use App\Modules\Assistants\Models\Assistant;
use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Auth\Services\ImpersonationService;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Chambers\Database\Factories\ChamberFactory;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Desktop\Models\Device;
use App\Modules\Desktop\Models\SyncChange;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Doctors\Support\DoctorScope;
use App\Modules\Prescriptions\Data\PatientInputData;
use App\Modules\Prescriptions\Data\VitalsInputData;
use App\Modules\Prescriptions\Models\DoctorPatient;
use App\Modules\Prescriptions\Models\Prescription;
use App\Modules\Prescriptions\Services\PatientService;
use App\Modules\Prescriptions\Services\PatientVitalService;
use App\Modules\Prescriptions\Support\RxDefaults;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;

beforeEach(function (): void {
    $this->seed(CatalogSeeder::class);
    $this->user = User::factory()->create();
    $this->doctor = Doctor::factory()->create(['user_id' => $this->user->id]);
    $this->chamber = Chamber::factory()->create(['doctor_id' => $this->doctor->id, 'schedule' => ChamberFactory::schedule([], '09:00', '21:00')]);
});

/** Signs in on the website and turns offline use on, as the page does. */
function offlineBrowser($test, User $user): Device
{
    $test->actingAs($user)->withHeader('Referer', config('app.url'));
    $id = $test->postJson('/api/v1/desktop/devices', ['device' => ['uid' => (string) Str::uuid(), 'name' => 'Chrome on Windows', 'platform' => 'web']])
        ->assertCreated()->json('data.device.id');
    $device = Device::query()->findOrFail($id);
    $test->withHeader(Device::HEADER, $device->uid);

    return $device;
}

function browserPatient(Doctor $doctor, string $name, string $phone): DoctorPatient
{
    $scope = new DoctorScope($doctor->id);
    $patient = app(PatientService::class)->create($scope, PatientInputData::from(['name' => $name, 'phone' => $phone, 'age' => '40y', 'gender' => 'female']));

    return DoctorPatient::query()->where('doctor_id', $doctor->id)->where('patient_id', $patient->id)->firstOrFail();
}

it('lets a browser sync with the sign-in it has, and only with the header that names it', function (): void {
    $device = offlineBrowser($this, $this->user);

    $this->getJson('/api/v1/desktop/sync/pull')->assertOk();
    expect($device->refresh())->token_id->toBeNull()->session_id->not->toBeNull()->last_pulled_at->not->toBeNull();

    $this->withHeader(Device::HEADER, (string) Str::uuid())->getJson('/api/v1/desktop/sync/pull')->assertForbidden();
    $this->flushHeaders()->withHeader('Referer', config('app.url'))->getJson('/api/v1/desktop/sync/pull')->assertForbidden();
});

it('refuses a browser of another person', function (): void {
    $device = offlineBrowser($this, $this->user);
    $other = User::factory()->create();
    Doctor::factory()->create(['user_id' => $other->id]);

    $this->actingAs($other)->withHeader(Device::HEADER, $device->uid)->getJson('/api/v1/desktop/sync/pull')->assertForbidden();
});

it('counts a browser as removed although another person used it before', function (): void {
    $first = offlineBrowser($this, $this->user);
    $other = User::factory()->create();
    Doctor::factory()->create(['user_id' => $other->id]);
    $this->actingAs($other)->postJson('/api/v1/desktop/devices', ['device' => ['uid' => $first->uid, 'name' => 'Chrome']])->assertCreated();
    $second = Device::query()->where('user_id', $other->id)->firstOrFail();
    $this->getJson("/api/v1/desktop/devices/{$first->uid}")->assertJsonPath('data.removed', false);

    $this->delete("/dashboard/settings/devices/{$second->id}")->assertRedirect();

    $this->getJson("/api/v1/desktop/devices/{$first->uid}")->assertJsonPath('data.removed', true);
});

it('never sets up a browser for an admin who signed in as the doctor', function (): void {
    $this->actingAs($this->user)->withSession([ImpersonationService::SESSION_KEY => User::factory()->create()->id])->withHeader('Referer', config('app.url'))
        ->postJson('/api/v1/desktop/devices', ['device' => ['uid' => (string) Str::uuid(), 'name' => 'Chrome']])->assertForbidden();

    expect(Device::query()->count())->toBe(0);
});

it('ends the sign-in of a removed browser and stops its sync', function (): void {
    config(['session.driver' => 'database']);
    $device = offlineBrowser($this, $this->user);
    $device->update(['session_id' => 'other-computer']);
    session()->getHandler()->write('other-computer', 'data');
    $token = $this->user->refresh()->remember_token;

    $this->delete("/dashboard/settings/devices/{$device->id}")->assertRedirect();

    expect(session()->getHandler()->read('other-computer'))->toBe('')
        ->and($this->user->refresh()->remember_token)->not->toBe($token)
        ->and($device->refresh())->revoked_at->not->toBeNull()->session_id->toBeNull();
    $this->getJson('/api/v1/desktop/sync/pull')->assertForbidden();
    $this->getJson("/api/v1/desktop/devices/{$device->uid}")->assertOk()->assertJsonPath('data.removed', true);
});

it('keeps the person signed in who removes the browser they are using', function (): void {
    $device = offlineBrowser($this, $this->user);
    $device->update(['session_id' => $here = Str::random(40)]);
    $this->withCookie(config('session.cookie'), $here);
    $token = $this->user->refresh()->remember_token;

    $this->delete("/dashboard/settings/devices/{$device->id}")->assertRedirect();

    expect($device->refresh()->isRevoked())->toBeTrue()->and($this->user->refresh()->remember_token)->toBe($token);
    $this->get('/dashboard/settings/devices')->assertOk();
});

it('marks what a browser saves on the website as its own change', function (): void {
    $device = offlineBrowser($this, $this->user);
    $book = fn (string $phone) => $this->post('/dashboard/appointments', [
        'chamber_id' => $this->chamber->id, 'date' => now()->addDay()->toDateString(), 'patient_name' => 'Rahela Khatun', 'patient_phone' => $phone, 'patient_gender' => 'female', 'patient_age' => 40,
    ])->assertRedirect();
    $origin = fn () => SyncChange::query()->where('syncable_type', 'appointment')->where('syncable_id', Appointment::query()->max('id'))->latest('id')->value('origin_device_id');

    $book('01711223344');
    expect($origin())->toBe($device->id);

    $this->withHeader(Device::HEADER, (string) Str::uuid());
    $book('01711223355');
    expect($origin())->toBeNull();
});

it('gives back a patient a browser had let go with all their records, by id or phone, but never another doctor’s', function (): void {
    offlineBrowser($this, $this->user);
    $scope = new DoctorScope($this->doctor->id, userId: $this->user->id);
    $mine = browserPatient($this->doctor, 'Rahela Khatun', '01711223344');
    app(PatientVitalService::class)->record($scope, $mine->patient_id, VitalsInputData::from(['pulse' => '78']));
    Prescription::query()->create(['doctor_id' => $this->doctor->id, 'patient_id' => $mine->patient_id, 'status' => 'draft', 'revision' => 1, 'lock_version' => 1, 'date' => now()->toDateString(), 'content' => RxDefaults::content()]);
    $theirs = browserPatient(Doctor::factory()->create(), 'Rahela Khatun', '01711223344');
    $ask = fn (array $query) => $this->getJson('/api/v1/desktop/sync/patients?'.http_build_query($query))->assertOk()->json('data.changes');

    foreach ([['uuids' => [$mine->uuid, $theirs->uuid]], ['phones' => ['+8801711223344']]] as $query) {
        $changes = $ask($query);
        expect(array_column($changes, 'type'))->toBe(['patient', 'prescription', 'vital'])
            ->and($changes[0])->toMatchArray(['uuid' => $mine->uuid, 'online_id' => $mine->patient_id])
            ->and($changes[0]['version'])->toBeGreaterThan(0)
            ->and($changes[1]['data']['patient_uuid'])->toBe($mine->uuid);
    }
    expect($ask(['uuids' => [$theirs->uuid]]))->toBe([]);
});

it('serves the worker from the root of the site, and nothing before a build', function (): void {
    $this->withoutVite();
    $disk = Storage::fake('local');
    $this->app->usePublicPath($disk->path(''));
    $this->get('/sw.js')->assertNotFound();

    $disk->put('build/manifest.json', json_encode(['src/offline/worker.ts' => ['file' => 'assets/worker-abc.js']]));

    $this->get('/sw.js')->assertOk()->assertHeader('Service-Worker-Allowed', '/')->assertSee('import "/build/assets/worker-abc.js"', false);
});

it('shows the page for no internet to doctors and assistants', function (): void {
    $assistant = User::factory()->role(UserRole::Assistant)->create();
    Assistant::query()->create(['doctor_id' => $this->doctor->id, 'user_id' => $assistant->id, 'permissions' => ['appointments.view']])->chambers()->sync([$this->chamber->id]);

    foreach ([$this->user, $assistant] as $person) {
        $this->actingAs($person)->get('/dashboard/offline')->assertInertia(fn (AssertableInertia $page) => $page->component('Dashboard/Offline'));
    }
});
