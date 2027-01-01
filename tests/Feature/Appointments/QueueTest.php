<?php

use App\Modules\Appointments\Actions\ChangeAppointmentStatusAction;
use App\Modules\Appointments\Enums\AppointmentStatus;
use App\Modules\Appointments\Models\Appointment;
use App\Modules\Appointments\Services\QueueService;
use App\Modules\Assistants\Models\Assistant;
use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Chambers\Database\Factories\ChamberFactory;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Desktop\Models\SyncChange;
use App\Modules\Desktop\Syncers\AppointmentSyncer;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Doctors\Support\DoctorScope;
use App\Modules\Sms\Models\SmsLog;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia as Assert;

function queueSetup(): array
{
    $user = User::factory()->create();
    $doctor = Doctor::factory()->create(['user_id' => $user->id, 'title' => 'Dr.', 'first_name' => 'Anika', 'last_name' => 'Rahman']);
    $schedule = ChamberFactory::schedule([], '00:00', '23:59');
    $main = Chamber::factory()->create(['doctor_id' => $doctor->id, 'schedule' => $schedule, 'name' => 'Green Life Clinic', 'position' => 1]);
    $branch = Chamber::factory()->create(['doctor_id' => $doctor->id, 'schedule' => $schedule, 'name' => 'Lake View Clinic', 'position' => 2]);

    return [$user, $doctor, $main, $branch];
}

function queueAssistant(Doctor $doctor, array $chambers, array $permissions): User
{
    $user = User::factory()->role(UserRole::Assistant)->create();
    $assistant = Assistant::query()->create(['doctor_id' => $doctor->id, 'user_id' => $user->id, 'permissions' => $permissions]);
    $assistant->chambers()->sync(array_map(fn (Chamber $chamber): int => $chamber->id, $chambers));

    return $user;
}

function queueSeed(Chamber $chamber, array $serials, AppointmentStatus $status = AppointmentStatus::Confirmed, ?string $date = null): Collection
{
    return collect($serials)->mapWithKeys(fn (int $serial): array => [
        $serial => Appointment::factory()->status($status, $serial)->create([
            'chamber_id' => $chamber->id,
            'date' => $date ?? now()->toDateString(),
            'patient_name' => 'Rahim Chowdhury',
            'patient_phone' => '01712'.str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT),
        ]),
    ]);
}

function queueTick(int $seconds = 1): void
{
    test()->travel($seconds)->seconds();
}

function queueState(Chamber $chamber): array
{
    return app(QueueService::class)->state($chamber);
}

beforeEach(function (): void {
    $this->seed(CatalogSeeder::class);
    $this->travelTo(CarbonImmutable::today()->setTime(12, 0));
});

it('calls the lowest confirmed serial first and skips pending, cancelled and other days', function (): void {
    [$user, , $chamber, $branch] = queueSetup();

    queueSeed($chamber, [1, 3, 4]);
    queueSeed($chamber, [2], AppointmentStatus::Cancelled);
    queueSeed($chamber, [1], AppointmentStatus::Confirmed, now()->subDay()->toDateString());
    queueSeed($branch, [1]);
    Appointment::factory()->create(['chamber_id' => $chamber->id, 'date' => now()->toDateString()]);

    $this->actingAs($user);

    expect(queueState($chamber))->toMatchArray(['now' => null, 'next' => [1, 3, 4], 'waiting' => 3, 'served' => 0, 'called_at' => null]);

    $seen = [];

    foreach (range(1, 4) as $ignored) {
        $this->post(route('dashboard.appointments.queue.next', $chamber->id))->assertRedirect();
        queueTick();
        $seen[] = queueState($chamber)['now'];
    }

    expect($seen)->toBe([1, 3, 4, 4])
        ->and(queueState($chamber))->toMatchArray(['now' => 4, 'next' => [], 'waiting' => 0, 'served' => 3])
        ->and(queueState($branch))->toMatchArray(['now' => null, 'waiting' => 1, 'served' => 0]);
});

it('lists at most three upcoming serials in order', function (): void {
    [, , $chamber] = queueSetup();
    queueSeed($chamber, [7, 2, 9, 4, 5]);

    expect(queueState($chamber))->toMatchArray(['next' => [2, 4, 5], 'waiting' => 5]);
});

it('brings back a skipped patient with a specific call', function (): void {
    [$user, , $chamber] = queueSetup();
    $appointments = queueSeed($chamber, [1, 2, 3]);

    $this->actingAs($user);

    foreach (range(1, 3) as $ignored) {
        $this->post(route('dashboard.appointments.queue.next', $chamber->id))->assertRedirect();
        queueTick();
    }

    expect(queueState($chamber)['now'])->toBe(3);

    $this->post(route('dashboard.appointments.queue.call', [$chamber->id, $appointments[1]->id]))->assertRedirect();

    expect(queueState($chamber))->toMatchArray(['now' => 1, 'next' => [], 'waiting' => 0, 'served' => 3]);
});

it('can call a waiting patient out of order', function (): void {
    [$user, , $chamber] = queueSetup();
    $appointments = queueSeed($chamber, [1, 2, 3]);

    $this->actingAs($user)->post(route('dashboard.appointments.queue.call', [$chamber->id, $appointments[3]->id]))->assertRedirect();

    expect(queueState($chamber))->toMatchArray(['now' => 3, 'next' => [1, 2], 'waiting' => 2, 'served' => 1]);
});

it('refuses to call what cannot be called', function (): void {
    [$user, , $chamber, $branch] = queueSetup();
    $pending = Appointment::factory()->create(['chamber_id' => $chamber->id, 'date' => now()->toDateString()]);
    $cancelled = queueSeed($chamber, [2], AppointmentStatus::Cancelled)[2];
    $foreign = queueSeed($branch, [1])[1];
    $yesterday = queueSeed($chamber, [1], AppointmentStatus::Confirmed, now()->subDay()->toDateString())[1];

    $this->actingAs($user);

    $this->postJson(route('dashboard.appointments.queue.call', [$chamber->id, $pending->id]))->assertUnprocessable()->assertJsonValidationErrors('appointment');
    $this->postJson(route('dashboard.appointments.queue.call', [$chamber->id, $cancelled->id]))->assertUnprocessable();
    $this->postJson(route('dashboard.appointments.queue.call', [$chamber->id, $foreign->id]))->assertNotFound();
    $this->postJson(route('dashboard.appointments.queue.call', [$chamber->id, $yesterday->id]))->assertNotFound();

    expect(Appointment::query()->whereNotNull('called_at')->count())->toBe(0);
});

it('does nothing when nobody is waiting', function (): void {
    [$user, , $chamber] = queueSetup();

    $this->actingAs($user)->post(route('dashboard.appointments.queue.next', $chamber->id))->assertRedirect();
    $this->post(route('dashboard.appointments.queue.recall', $chamber->id))->assertRedirect();

    expect(queueState($chamber))->toBe(['now' => null, 'next' => [], 'next_reports' => [], 'waiting' => 0, 'served' => 0, 'called_at' => null]);
});

it('recalls the current patient so screens announce them again', function (): void {
    [$user, , $chamber] = queueSetup();
    queueSeed($chamber, [1, 2]);

    $this->actingAs($user)->post(route('dashboard.appointments.queue.next', $chamber->id))->assertRedirect();
    $first = queueState($chamber);

    queueTick(45);
    $this->post(route('dashboard.appointments.queue.recall', $chamber->id))->assertRedirect();
    $second = queueState($chamber);

    expect($second['now'])->toBe(1)
        ->and($second['served'])->toBe(1)
        ->and($second['next'])->toBe([2])
        ->and(CarbonImmutable::parse($second['called_at'])->greaterThan(CarbonImmutable::parse($first['called_at'])))->toBeTrue();
});

it('keeps assistants without the status permission out of the queue', function (): void {
    [, $doctor, $chamber] = queueSetup();
    $appointment = queueSeed($chamber, [1])[1];
    $assistant = queueAssistant($doctor, [$chamber], ['appointments.view', 'appointments.book']);

    $this->actingAs($assistant);

    $this->get(route('dashboard.appointments.queue'))->assertForbidden();
    $this->post(route('dashboard.appointments.queue.next', $chamber->id))->assertForbidden();
    $this->post(route('dashboard.appointments.queue.call', [$chamber->id, $appointment->id]))->assertForbidden();
    $this->post(route('dashboard.appointments.queue.recall', $chamber->id))->assertForbidden();
    $this->post(route('dashboard.appointments.queue.token', $chamber->id))->assertForbidden();

    expect(Appointment::query()->whereNotNull('called_at')->count())->toBe(0)
        ->and($chamber->fresh()->queue_token)->toBeNull();
});

it('keeps assistants inside their own chambers', function (): void {
    [, $doctor, $chamber, $branch] = queueSetup();
    $inside = queueSeed($chamber, [1])[1];
    $outside = queueSeed($branch, [1])[1];
    $assistant = queueAssistant($doctor, [$chamber], ['appointments.status']);

    $this->actingAs($assistant);

    $this->post(route('dashboard.appointments.queue.next', $branch->id))->assertForbidden();
    $this->post(route('dashboard.appointments.queue.call', [$branch->id, $outside->id]))->assertForbidden();
    $this->post(route('dashboard.appointments.queue.recall', $branch->id))->assertForbidden();
    $this->post(route('dashboard.appointments.queue.token', $branch->id))->assertForbidden();

    expect(Appointment::query()->whereNotNull('called_at')->count())->toBe(0)
        ->and($branch->fresh()->queue_token)->toBeNull();

    $this->post(route('dashboard.appointments.queue.next', $chamber->id))->assertRedirect();

    expect($inside->fresh()->called_at)->not->toBeNull()
        ->and($outside->fresh()->called_at)->toBeNull();
});

it('does not let a doctor touch another doctor\'s chamber', function (): void {
    [$user] = queueSetup();
    [, , $foreign] = queueSetup();
    $appointment = queueSeed($foreign, [1])[1];

    $this->actingAs($user);

    $this->post(route('dashboard.appointments.queue.next', $foreign->id))->assertNotFound();
    $this->post(route('dashboard.appointments.queue.call', [$foreign->id, $appointment->id]))->assertNotFound();
    $this->post(route('dashboard.appointments.queue.recall', $foreign->id))->assertNotFound();
    $this->post(route('dashboard.appointments.queue.token', $foreign->id))->assertNotFound();

    expect($appointment->fresh()->called_at)->toBeNull();
});

it('serves a public state with no patient names or phones', function (): void {
    [, $doctor, $chamber] = queueSetup();
    queueSeed($chamber, [1, 2]);
    $service = app(QueueService::class);
    $service->callNext(new DoctorScope($doctor->id), $chamber->id);
    $token = $service->token($chamber);

    $response = $this->getJson(route('queue.state', $token))->assertOk();

    expect(array_keys($response->json()))->toBe(['now', 'next', 'next_reports', 'waiting', 'served', 'called_at'])
        ->and($response->json())->toMatchArray(['now' => 1, 'next' => [2], 'waiting' => 1, 'served' => 1])
        ->and($response->getContent())->not->toContain('Rahim')->not->toContain('01712');

    $this->get(route('queue.display', $token))
        ->assertOk()
        ->assertSee('noindex', false)
        ->assertSee('Green Life Clinic')
        ->assertSee('Dr. Anika Rahman')
        ->assertDontSee('Rahim')
        ->assertViewHas('chamber', 'Green Life Clinic')
        ->assertViewHas('doctor', 'Dr. Anika Rahman')
        ->assertViewHas('token', $token);
});

it('shows a patient how many are ahead of them', function (): void {
    [, $doctor, $chamber] = queueSetup();
    $appointments = queueSeed($chamber, [1, 2, 3]);
    $service = app(QueueService::class);
    $token = $service->token($chamber);
    $reference = $appointments[3]->reference;

    $this->get(route('queue.patient', $reference))
        ->assertOk()
        ->assertSee('noindex', false)
        ->assertViewHas('patient', fn (array $patient): bool => $patient['serial'] === 3
            && $patient['status'] === 'confirmed'
            && $patient['expected_time'] === '17:00'
            && $patient['called'] === false
            && $patient['ahead'] === 2
            && $patient['queue']['waiting'] === 3)
        ->assertViewHas('chamber', 'Green Life Clinic')
        ->assertViewHas('doctor', 'Dr. Anika Rahman');

    $service->callNext(new DoctorScope($doctor->id), $chamber->id);

    $this->getJson(route('queue.patient.state', $reference))
        ->assertOk()
        ->assertJsonPath('ahead', 1)
        ->assertJsonPath('called', false)
        ->assertJsonPath('queue.now', 1)
        ->assertJsonMissingPath('patient_name');

    queueTick();
    $service->callNext(new DoctorScope($doctor->id), $chamber->id);
    queueTick();
    $service->callNext(new DoctorScope($doctor->id), $chamber->id);

    $this->getJson(route('queue.patient.state', $reference))
        ->assertOk()
        ->assertJsonPath('ahead', 0)
        ->assertJsonPath('called', true)
        ->assertJsonPath('queue.now', 3);
});

it('answers 404 for unknown tokens and references and for past days', function (): void {
    [, , $chamber] = queueSetup();
    $today = queueSeed($chamber, [1])[1];
    $past = queueSeed($chamber, [2], AppointmentStatus::Confirmed, now()->subDay()->toDateString())[2];

    $this->get(route('queue.display', 'nope'))->assertNotFound();
    $this->getJson(route('queue.state', 'nope'))->assertNotFound();
    $this->get('/s/APT-ZZZZZZZZ')->assertNotFound();
    $this->getJson('/s/APT-ZZZZZZZZ/state')->assertNotFound();
    $this->get('/s/not-a-reference')->assertNotFound();
    $this->get(route('queue.patient', $past->reference))->assertNotFound();

    $this->get(route('queue.patient', $today->reference))->assertOk();
});

it('tells a patient booked for a later day when the live serial opens', function (): void {
    [, , $chamber] = queueSetup();
    $later = queueSeed($chamber, [4], AppointmentStatus::Confirmed, now()->addDays(2)->toDateString())[4];

    $this->getJson(route('queue.patient.state', $later->reference))
        ->assertOk()
        ->assertJsonPath('today', false)
        ->assertJsonPath('serial', 4)
        ->assertJsonPath('ahead', 0)
        ->assertJsonPath('queue.now', null);
});

it('puts the live serial link in the confirmed SMS', function (): void {
    [, $doctor, $chamber] = queueSetup();
    $appointment = Appointment::factory()->create(['doctor_id' => $doctor->id, 'chamber_id' => $chamber->id, 'date' => now()->addDay()->toDateString(), 'status' => 'pending']);

    app(ChangeAppointmentStatusAction::class)->handle(new DoctorScope($doctor->id), $appointment->id, AppointmentStatus::Confirmed);

    expect(SmsLog::query()->where('kind', 'confirmed')->value('body'))
        ->toContain(route('queue.patient', $appointment->reference));
});

it('generates a token lazily and keeps it stable', function (): void {
    [, , $chamber] = queueSetup();
    $service = app(QueueService::class);

    $first = $service->token($chamber);

    expect($first)->toHaveLength(40)
        ->and($chamber->fresh()->queue_token)->toBe($first)
        ->and($service->token($chamber->fresh()))->toBe($first)
        ->and($service->token(Chamber::query()->findOrFail($chamber->id)))->toBe($first);
});

it('offers the voices a screen can call serials with', function (string $locale, array $voices): void {
    [, , $chamber] = queueSetup();
    app()->setLocale($locale);

    $this->view('appointments::queue.display', ['chamber' => $chamber->name, 'doctor' => 'Dr. Rahman', 'state' => QueueService::blank(), 'token' => str_repeat('a', 40)])
        ->assertSeeInOrder($voices);
})->with([
    ['en', ['Voice: Bangla', 'Voice: English', 'Voice: Bangla and English', 'Chime only', 'Turn on sound']],
    ['bn', ['কণ্ঠ: বাংলা', 'কণ্ঠ: ইংরেজি', 'কণ্ঠ: বাংলা ও ইংরেজি', 'শুধু ঘণ্টা', 'শব্দ চালু করুন']],
]);

it('kills the old display url when the token is rotated', function (): void {
    [$user, , $chamber] = queueSetup();
    queueSeed($chamber, [1]);
    $old = app(QueueService::class)->token($chamber);

    $this->get(route('queue.display', $old))->assertOk();

    $this->actingAs($user)->post(route('dashboard.appointments.queue.token', $chamber->id))->assertRedirect()->assertSessionHas('success');

    $new = $chamber->fresh()->queue_token;

    expect($new)->toHaveLength(40)->not->toBe($old);

    $this->get(route('queue.display', $old))->assertNotFound();
    $this->getJson(route('queue.state', $old))->assertNotFound();
    $this->get(route('queue.display', $new))->assertOk();
});

it('gives the dashboard page its chambers, state and roster', function (): void {
    [$user, , $chamber, $branch] = queueSetup();
    queueSeed($branch, [1, 2]);
    queueSeed($branch, [3], AppointmentStatus::Completed);
    queueSeed($branch, [4], AppointmentStatus::Cancelled);
    $today = now()->toDateString();

    $this->actingAs($user)
        ->get(route('dashboard.appointments.queue', ['chamber' => $branch->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard/Appointments/Queue', false)
            ->has('chambers', 2)
            ->where('chambers.0.id', $chamber->id)
            ->where('chambers.0.name', 'Green Life Clinic')
            ->where('chambers.0.display_url', route('queue.display', $chamber->fresh()->queue_token))
            ->where('chambers.1.display_url', route('queue.display', $branch->fresh()->queue_token))
            ->where('chamberId', $branch->id)
            ->where('date', $today)
            ->where('state', ['now' => null, 'next' => [1, 2], 'next_reports' => [], 'waiting' => 2, 'served' => 0, 'called_at' => null])
            ->has('today', 3)
            ->where('today.0.serial', 1)
            ->where('today.0.patient_name', 'Rahim Chowdhury')
            ->where('today.0.status', 'confirmed')
            ->where('today.0.expected_time', '17:00')
            ->where('today.0.called_at', null)
            ->where('today.2.status', 'completed'));

    $this->get(route('dashboard.appointments.queue'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('chamberId', $chamber->id)->where('today', [])->where('state.waiting', 0));
});

it('limits the dashboard page to the chambers an assistant may see', function (): void {
    [, $doctor, $chamber, $branch] = queueSetup();
    $assistant = queueAssistant($doctor, [$chamber], ['appointments.status']);

    $this->actingAs($assistant)
        ->get(route('dashboard.appointments.queue', ['chamber' => $branch->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard/Appointments/Queue', false)
            ->has('chambers', 1)
            ->where('chambers.0.id', $chamber->id)
            ->where('chamberId', $chamber->id));

    expect($branch->fresh()->queue_token)->toBeNull();
});

it('keeps the called state out of the desktop sync feed', function (): void {
    [$user, , $chamber] = queueSetup();
    $appointment = queueSeed($chamber, [1])[1];
    $changes = SyncChange::query()->count();
    $updatedAt = $appointment->fresh()->updated_at;

    queueTick(120);
    $this->actingAs($user)->post(route('dashboard.appointments.queue.next', $chamber->id))->assertRedirect();

    $fresh = $appointment->fresh();

    expect($fresh->called_at)->not->toBeNull()
        ->and(SyncChange::query()->count())->toBe($changes)
        ->and($fresh->updated_at->equalTo($updatedAt))->toBeTrue()
        ->and((new AppointmentSyncer)->export($fresh))->not->toHaveKey('called_at');
});

it('starts a re-issued serial as waiting again', function (): void {
    [$user, , $chamber] = queueSetup();
    $appointment = queueSeed($chamber, [1])[1];

    $this->actingAs($user)->post(route('dashboard.appointments.queue.next', $chamber->id))->assertRedirect();

    expect(queueState($chamber))->toMatchArray(['now' => 1, 'served' => 1, 'waiting' => 0]);

    $this->patch(route('dashboard.appointments.status', $appointment->id), ['status' => 'pending'])->assertRedirect();
    $this->patch(route('dashboard.appointments.status', $appointment->id), ['status' => 'confirmed'])->assertRedirect();

    $fresh = $appointment->fresh();

    expect($fresh->serial)->toBe(1)
        ->and($fresh->called_at)->toBeNull();

    queueTick(31);

    expect(queueState($chamber))->toMatchArray(['now' => null, 'next' => [1], 'served' => 0, 'waiting' => 1]);
});

it('caches the state for five seconds and drops it on every write', function (): void {
    [, $doctor, $chamber] = queueSetup();
    queueSeed($chamber, [1, 2]);
    $service = app(QueueService::class);
    $scope = new DoctorScope($doctor->id);

    expect($service->state($chamber)['waiting'])->toBe(2);

    queueSeed($chamber, [3]);

    expect($service->state($chamber)['waiting'])->toBe(2)
        ->and($service->callNext($scope, $chamber->id)['waiting'])->toBe(2);

    queueSeed($chamber, [4]);

    expect($service->state($chamber)['waiting'])->toBe(2);

    queueTick(6);

    expect($service->state($chamber)['waiting'])->toBe(3);
});

it('polls the queue on its own rate limit, not the login one', function (): void {
    [, , $chamber] = queueSetup();
    $token = app(QueueService::class)->token($chamber);

    foreach (range(1, 12) as $hit) {
        $this->getJson(route('queue.state', $token))->assertOk();
    }

    $this->post('/patient/login', ['phone' => '01711111111'])->assertStatus(302);
});

it('clears the called state when an appointment is cancelled', function (): void {
    [, $doctor, $chamber] = queueSetup();
    $appointment = queueSeed($chamber, [1])->first();
    app(QueueService::class)->callNext(new DoctorScope($doctor->id), $chamber->id);

    app(ChangeAppointmentStatusAction::class)->handle(new DoctorScope($doctor->id), $appointment->id, AppointmentStatus::Cancelled);

    expect($appointment->fresh()->called_at)->toBeNull();
});
