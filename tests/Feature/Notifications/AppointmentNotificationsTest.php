<?php

use App\Modules\Appointments\Models\Appointment;
use App\Modules\Assistants\Models\Assistant;
use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Chambers\Database\Factories\ChamberFactory;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Notifications\Events\NotificationsChanged;
use App\Modules\Notifications\Jobs\NotifyNewAppointment;
use App\Modules\Organizations\Enums\MembershipStatus;
use App\Modules\Organizations\Enums\OrgRole;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationDoctor;
use App\Modules\Organizations\Models\OrganizationMember;
use Illuminate\Contracts\Broadcasting\Factory as BroadcastFactory;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->seed(CatalogSeeder::class);
    $this->doctorUser = User::factory()->create();
    $this->doctor = Doctor::factory()->create(['user_id' => $this->doctorUser->id]);
    $schedule = ChamberFactory::schedule([], '00:00', '23:59');
    $this->chamber = Chamber::factory()->create(['doctor_id' => $this->doctor->id, 'schedule' => $schedule]);
    $this->otherChamber = Chamber::factory()->create(['doctor_id' => $this->doctor->id, 'schedule' => $schedule]);
});

function notifiedAssistant(Doctor $doctor, Chamber $chamber, ?array $permissions = null): User
{
    $user = User::factory()->role(UserRole::Assistant)->create();
    Assistant::query()->create(['doctor_id' => $doctor->id, 'user_id' => $user->id, 'permissions' => $permissions])->chambers()->sync([$chamber->id]);

    return $user;
}

function notifiedOrganization(Doctor $doctor, Chamber $chamber): Organization
{
    $organization = Organization::factory()->create(['type' => 'clinic']);
    OrganizationDoctor::query()->create([
        'organization_id' => $organization->id, 'doctor_id' => $doctor->id, 'status' => MembershipStatus::Active, 'joined_at' => now(),
        'appointments_enabled' => true, 'appointment_chambers' => [$chamber->id],
    ]);

    return $organization;
}

function notifiedStaff(Organization $organization, OrgRole $role = OrgRole::Reception, ?array $permissions = null): User
{
    $user = User::factory()->role(UserRole::Organization)->create();
    OrganizationMember::query()->create(['organization_id' => $organization->id, 'user_id' => $user->id, 'role' => $role, 'permissions' => $permissions]);

    return $user;
}

function notifiedBooking(Chamber $chamber, array $overrides = []): array
{
    return [
        'chamber_id' => $chamber->id, 'date' => now()->addDay()->toDateString(), 'patient_name' => 'Karim Uddin',
        'patient_phone' => '01712345678', 'patient_gender' => 'male', 'patient_age' => 40, ...$overrides,
    ];
}

it('notifies the doctor, assistants and clinic staff who follow the chamber when a patient books', function (): void {
    $organization = notifiedOrganization($this->doctor, $this->chamber);
    $told = [
        $this->doctorUser,
        notifiedAssistant($this->doctor, $this->chamber),
        notifiedStaff($organization),
    ];
    $notTold = [
        notifiedAssistant($this->doctor, $this->otherChamber),
        notifiedAssistant($this->doctor, $this->chamber, ['patients.manage']),
        notifiedStaff($organization, OrgRole::Viewer),
        notifiedStaff(Organization::factory()->create(['type' => 'clinic'])),
        User::factory()->create(),
    ];
    Event::fake([NotificationsChanged::class]);

    $this->postJson('/api/v1/appointments', notifiedBooking($this->chamber))->assertCreated();

    foreach ($told as $user) {
        expect($user->notifications()->sole()->data)->toBe(['appointment_id' => Appointment::query()->sole()->id]);
    }

    foreach ($notTold as $user) {
        expect($user->notifications()->count())->toBe(0);
    }

    Event::assertDispatched(NotificationsChanged::class, fn (NotificationsChanged $event): bool => $event->broadcastWith() === []
        && collect($event->userIds)->sort()->values()->all() === collect($told)->pluck('id')->sort()->values()->all());
});

it('does not notify the person who added the appointment', function (): void {
    $assistant = notifiedAssistant($this->doctor, $this->chamber);

    $this->actingAs($assistant)->post('/dashboard/appointments', notifiedBooking($this->chamber))->assertSessionHasNoErrors();

    expect($assistant->notifications()->count())->toBe(0)->and($this->doctorUser->notifications()->count())->toBe(1);
});

it('notifies the doctor about a public booking even when they are the one signed in', function (): void {
    $this->actingAs($this->doctorUser)->postJson('/api/v1/appointments', notifiedBooking($this->chamber))->assertCreated();

    expect($this->doctorUser->notifications()->count())->toBe(1);
});

it('notifies the doctor when clinic staff add an appointment', function (): void {
    $staff = notifiedStaff(notifiedOrganization($this->doctor, $this->chamber));

    $this->actingAs($staff)->post('/org/appointments', notifiedBooking($this->chamber))->assertSessionHasNoErrors();

    expect($staff->notifications()->count())->toBe(0)->and($this->doctorUser->notifications()->count())->toBe(1);
});

it('notifies once about an upcoming appointment synced from the desktop app, and never about a past one', function (): void {
    $assistant = notifiedAssistant($this->doctor, $this->chamber);
    $token = $this->postJson('/api/v1/desktop/login', [
        'email' => $this->doctorUser->email, 'password' => 'password',
        'device' => ['uid' => (string) Str::uuid(), 'name' => 'Clinic PC', 'platform' => 'linux', 'app_version' => '0.1.0'],
    ])->json('data.token');
    $change = fn (string $uuid, string $reference, string $date): array => ['type' => 'appointment', 'uuid' => $uuid, 'operation' => 'upsert', 'data' => [
        'reference' => $reference, 'chamber_id' => $this->chamber->id, 'patient_name' => 'Rahela', 'patient_phone' => '01722222222',
        'patient_gender' => 'female', 'date' => $date, 'status' => 'pending',
    ]];
    $upcoming = $change((string) Str::uuid(), 'AP-NEW-1', now()->toDateString());

    foreach ([$upcoming, $upcoming, $change((string) Str::uuid(), 'AP-OLD-1', now()->subDay()->toDateString())] as $item) {
        $this->postJson('/api/v1/desktop/sync/push', ['changes' => [$item]], ['Authorization' => "Bearer {$token}"])->assertJsonPath('data.results.0.status', 'applied');
    }

    expect($assistant->notifications()->count())->toBe(1)->and($this->doctorUser->notifications()->count())->toBe(0);
});

it('does not repeat a notification when the job is retried', function (): void {
    $appointment = Appointment::factory()->create(['doctor_id' => $this->doctor->id, 'chamber_id' => $this->chamber->id]);

    NotifyNewAppointment::dispatch($appointment->id, null);
    NotifyNewAppointment::dispatch($appointment->id, null);

    expect($this->doctorUser->notifications()->count())->toBe(1);
});

it('still books and stores the notification when the realtime server is down', function (): void {
    Exceptions::fake();
    $this->mock(BroadcastFactory::class)->shouldReceive('queue', 'connection')->andThrow(new RuntimeException('Reverb is down'));

    $this->postJson('/api/v1/appointments', notifiedBooking($this->chamber))->assertCreated();

    expect($this->doctorUser->notifications()->count())->toBe(1);
    Exceptions::assertReported(RuntimeException::class);
});

it('lists what the bell shows and links to a page the person can open', function (): void {
    $organization = notifiedOrganization($this->doctor, $this->chamber);
    $desk = notifiedStaff($organization);
    $watcher = notifiedStaff($organization, OrgRole::Viewer, ['appointments.view']);
    $this->postJson('/api/v1/appointments', notifiedBooking($this->chamber))->assertCreated();
    $id = Appointment::query()->sole()->id;

    $this->actingAs($this->doctorUser)->getJson('/notifications')->assertOk()
        ->assertJsonPath('data.unread', 1)
        ->assertJsonPath('data.items.0.patient_name', 'Karim Uddin')
        ->assertJsonPath('data.items.0.chamber_name', $this->chamber->name)
        ->assertJsonPath('data.items.0.doctor_name', null)
        ->assertJsonPath('data.items.0.read', false)
        ->assertJsonPath('data.items.0.url', "/dashboard/appointments/{$id}/edit");

    $this->actingAs($desk)->getJson('/notifications')
        ->assertJsonPath('data.items.0.doctor_name', $this->doctor->fullName())
        ->assertJsonPath('data.items.0.url', "/org/appointments/{$id}/edit");

    $this->actingAs($watcher)->getJson('/notifications')->assertJsonPath('data.items.0.url', '/org/appointments');
});

it('marks one or all of the person\'s own notifications read', function (): void {
    $assistant = notifiedAssistant($this->doctor, $this->chamber);
    $this->postJson('/api/v1/appointments', notifiedBooking($this->chamber));
    $this->postJson('/api/v1/appointments', notifiedBooking($this->chamber, ['patient_phone' => '01799999999']));
    $id = $this->doctorUser->notifications()->first()->id;

    $this->actingAs($assistant)->postJson("/notifications/{$id}/read")->assertNotFound();

    $this->actingAs($this->doctorUser)->postJson("/notifications/{$id}/read")->assertNoContent();
    $this->getJson('/notifications')->assertJsonPath('data.unread', 1);

    $this->postJson('/notifications/read-all')->assertNoContent();
    $this->getJson('/notifications')->assertJsonPath('data.unread', 0)->assertJsonCount(2, 'data.items');
    expect($assistant->unreadNotifications()->count())->toBe(2);
});

it('hides old notifications as soon as access is removed', function (): void {
    $assistant = notifiedAssistant($this->doctor, $this->chamber);
    $organization = notifiedOrganization($this->doctor, $this->chamber);
    $staff = notifiedStaff($organization);
    $this->postJson('/api/v1/appointments', notifiedBooking($this->chamber));

    Assistant::query()->where('user_id', $assistant->id)->sole()->chambers()->sync([$this->otherChamber->id]);
    OrganizationDoctor::query()->update(['appointments_enabled' => false]);

    foreach ([$assistant, $staff] as $user) {
        $this->actingAs($user)->getJson('/notifications')->assertJsonPath('data.unread', 0)->assertJsonCount(0, 'data.items');
    }
});

it('shows clinic staff only the notifications of the organization they are working in', function (): void {
    $staff = notifiedStaff(notifiedOrganization($this->doctor, $this->chamber));
    $second = Organization::factory()->create(['type' => 'clinic']);
    OrganizationMember::query()->create(['organization_id' => $second->id, 'user_id' => $staff->id, 'role' => OrgRole::Reception]);
    $this->postJson('/api/v1/appointments', notifiedBooking($this->chamber));

    $this->actingAs($staff)->getJson('/notifications')->assertJsonPath('data.unread', 1);
    $this->withSession(['org.current' => $second->id])->getJson('/notifications')->assertJsonPath('data.unread', 0);
});

it('gives the bell only to people who can see appointments', function (): void {
    config(['broadcasting.default' => 'reverb', 'broadcasting.connections.reverb.key' => 'public-key', 'broadcasting.connections.reverb.secret' => 'private-secret', 'broadcasting.connections.reverb.options' => ['host' => 'ws.example.com', 'port' => 443, 'scheme' => 'https']]);
    $viewer = notifiedStaff(notifiedOrganization($this->doctor, $this->chamber), OrgRole::Viewer);

    $this->actingAs($this->doctorUser)->get('/dashboard/appointments')->assertInertia(fn (Assert $page) => $page
        ->where('notifications.channel', "private-users.{$this->doctorUser->id}.notifications")
        ->where('notifications.list_url', '/dashboard/appointments')
        ->where('notifications.realtime', ['key' => 'public-key', 'host' => 'ws.example.com', 'port' => 443, 'tls' => true]));

    $this->actingAs($viewer)->get('/org')->assertInertia(fn (Assert $page) => $page->where('notifications', null));
});

it('lets a person listen only to their own channel', function (): void {
    config(['broadcasting.default' => 'reverb', 'broadcasting.connections.reverb' => ['driver' => 'reverb', 'key' => 'public-key', 'secret' => 'private-secret', 'app_id' => 'docora', 'options' => ['host' => 'ws.example.com', 'port' => 443, 'scheme' => 'https']]]);
    require base_path('routes/channels.php');
    $listen = fn (User $user) => $this->postJson('/broadcasting/auth', ['socket_id' => '1234.5678', 'channel_name' => "private-users.{$user->id}.notifications"]);

    $listen($this->doctorUser)->assertForbidden();
    $this->actingAs($this->doctorUser);
    $listen($this->doctorUser)->assertOk()->assertJsonStructure(['auth']);
    $listen(User::factory()->create())->assertForbidden();
});

it('turns away guests and patients', function (): void {
    $this->getJson('/notifications')->assertUnauthorized();
    $this->actingAs(User::factory()->role(UserRole::Patient)->create())->getJson('/notifications')->assertForbidden();
});
