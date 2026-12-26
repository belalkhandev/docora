<?php

use App\Modules\Appointments\Models\Appointment;
use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Enums\DoctorStatus;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Organizations\Enums\MembershipStatus;
use App\Modules\Organizations\Enums\OrgRole;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationDoctor;
use App\Modules\Organizations\Models\OrganizationMember;
use App\Modules\Sms\Models\SmsLog;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->seed(CatalogSeeder::class);
    $this->owner = User::factory()->role(UserRole::Organization)->create();
    $this->organization = Organization::factory()->withOwner($this->owner)->create(['type' => 'hospital']);
    $this->doctorUser = User::factory()->create();
    $this->doctor = Doctor::factory()->create(['user_id' => $this->doctorUser->id]);
    $this->shared = Chamber::factory()->create(['doctor_id' => $this->doctor->id]);
    $this->private = Chamber::factory()->create(['doctor_id' => $this->doctor->id]);
    $this->membership = OrganizationDoctor::query()->create([
        'organization_id' => $this->organization->id, 'doctor_id' => $this->doctor->id, 'status' => MembershipStatus::Active, 'joined_at' => now(),
        'appointments_enabled' => true, 'appointment_chambers' => [$this->shared->id],
    ]);
});

function orgBooking(Chamber $chamber, array $overrides = []): array
{
    return ['chamber_id' => $chamber->id, 'date' => today()->toDateString(), 'patient_name' => 'Rahela Khatun', 'patient_phone' => '01711111111', 'patient_gender' => 'female', 'patient_age' => 40, 'status' => 'confirmed', 'visit_type' => 'new', ...$overrides];
}

function frontDesk(Organization $organization, ?array $permissions = null, OrgRole $role = OrgRole::Reception): User
{
    $user = User::factory()->role(UserRole::Organization)->create();
    OrganizationMember::query()->create(['organization_id' => $organization->id, 'user_id' => $user->id, 'role' => $role, 'permissions' => $permissions]);

    return $user;
}

it('lets the front desk book, edit and confirm in shared chambers only', function (): void {
    $desk = frontDesk($this->organization);
    $hidden = Appointment::factory()->create(['doctor_id' => $this->doctor->id, 'chamber_id' => $this->private->id, 'date' => today()]);

    $this->actingAs($desk)->post('/org/appointments', orgBooking($this->shared))->assertSessionHasNoErrors()->assertRedirect('/org/appointments');
    $this->post('/org/appointments', orgBooking($this->private))->assertSessionHasErrors('chamber_id');

    $appointment = Appointment::query()->where('chamber_id', $this->shared->id)->sole();
    expect($appointment->serial)->toBe(1)->and($appointment->doctor_id)->toBe($this->doctor->id);

    $this->get('/org/appointments')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Org/Appointments/Index')
        ->has('appointments', 1)
        ->where('appointments.0.doctor_name', $this->doctor->fullName())
        ->where('stats.today', 1)
        ->has('doctors', 1)
        ->has('doctors.0.chambers', 1));

    $this->put("/org/appointments/{$appointment->id}", orgBooking($this->shared, ['patient_name' => 'Rahela Begum', 'visit_type' => 'report']))->assertSessionHasNoErrors();
    expect($appointment->refresh()->patient_name)->toBe('Rahela Begum')->and($appointment->serialLabel())->toBe('R-1');

    $this->patch("/org/appointments/{$appointment->id}/status", ['status' => 'completed'])->assertSessionHasNoErrors();
    $this->patch("/org/appointments/{$hidden->id}/status", ['status' => 'cancelled'])->assertNotFound();
    $this->get("/org/appointments/{$hidden->id}/edit")->assertNotFound();
});

it('runs the live queue of a shared chamber and no other', function (): void {
    $this->actingAs($this->owner)->post('/org/appointments', orgBooking($this->shared));

    $this->get('/org/appointments/queue')->assertOk()->assertInertia(fn (Assert $page) => $page->has('chambers', 1)->has('today', 1));
    $this->post("/org/appointments/queue/{$this->shared->id}/next")->assertSessionHasNoErrors();
    expect(Appointment::query()->sole()->called_at)->not->toBeNull();
    $this->post("/org/appointments/queue/{$this->private->id}/next")->assertSessionHasErrors('chamber_id');
});

it('stops as soon as the doctor switches it off, leaves, or has no appointments plan', function (string $change): void {
    $this->actingAs($this->owner)->post('/org/appointments', orgBooking($this->shared))->assertSessionHasNoErrors();
    $appointment = Appointment::query()->sole();
    $membership = "/dashboard/organizations/{$this->organization->id}";

    match ($change) {
        'switched off' => $this->actingAs($this->doctorUser)->put($membership, ['show_on_org_page' => true, 'catalog_enabled' => true, 'appointments_enabled' => false])->assertSessionHasNoErrors(),
        'left' => $this->actingAs($this->doctorUser)->delete($membership)->assertSessionHasNoErrors(),
        'no plan' => $this->doctor->update(['appointments_until' => now()->subYear()]),
    };

    $this->actingAs($this->owner)->get('/org/appointments')->assertInertia(fn (Assert $page) => $page->has('appointments', 0)->has('doctors', 0));
    $this->patch("/org/appointments/{$appointment->id}/status", ['status' => 'cancelled'])->assertNotFound();
})->with(['switched off', 'left', 'no plan']);

it('shares a chamber with one organization at a time and never one of another doctor', function (): void {
    $second = Organization::factory()->create(['type' => 'clinic']);
    $other = OrganizationDoctor::query()->create(['organization_id' => $second->id, 'doctor_id' => $this->doctor->id, 'status' => MembershipStatus::Active, 'joined_at' => now()]);
    $foreign = Chamber::factory()->create(['doctor_id' => Doctor::factory()->create(['user_id' => User::factory()->create()->id])->id]);

    $this->actingAs($this->doctorUser)->put("/dashboard/organizations/{$second->id}", [
        'show_on_org_page' => true, 'catalog_enabled' => true, 'appointments_enabled' => true, 'appointment_chambers' => [$this->shared->id, $foreign->id],
    ])->assertSessionHasNoErrors();

    expect($other->refresh()->appointment_chambers)->toBe([$this->shared->id])
        ->and($this->membership->refresh()->appointment_chambers)->toBeNull();
});

it('registers a doctor directly, texts the login and opens chambers for them', function (): void {
    $payload = ['title' => 'Dr.', 'full_name' => 'Nadia Rahman', 'email' => 'nadia@example.test', 'phone' => '01799999999', 'gender' => 'female', 'doctor_type' => 'medical', 'registration_number' => 'A-99001', 'specialties' => ['cardiology'], 'degrees' => 'MBBS'];

    $this->actingAs($this->owner)->post('/org/doctors', [...$payload, 'specialties' => [], 'degrees' => ''])->assertSessionHasErrors(['specialties', 'degrees']);
    $this->post('/org/doctors', $payload)->assertSessionHasNoErrors();

    $doctor = Doctor::query()->where('registration_number', 'A-99001')->sole();
    $membership = OrganizationDoctor::query()->where('doctor_id', $doctor->id)->sole();
    $body = (string) SmsLog::query()->where('recipient', '01799999999')->value('body');
    preg_match('/password (\S+)/', $body, $match);

    expect($doctor->status)->toBe(DoctorStatus::Pending)
        ->and($doctor->specialties()->pluck('slug')->all())->toBe(['cardiology'])
        ->and($membership->appointments_enabled)->toBeTrue()
        ->and(Hash::check($match[1], $doctor->user->password))->toBeTrue();

    $this->post('/org/doctors', $payload)->assertSessionHasErrors(['email', 'phone', 'registration_number']);
    $this->get("/org/doctors/{$membership->id}/chambers")->assertOk();
});

it('adds chambers for a member and keeps out of the doctor\'s own ones', function (): void {
    $base = "/org/doctors/{$this->membership->id}/chambers";
    $schedule = collect(['saturday', 'sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday'])
        ->map(fn (string $day): array => ['day' => $day, 'is_open' => true, 'sessions' => [['opens_at' => '09:00', 'closes_at' => '12:00', 'limit' => 20]]])->all();

    $this->actingAs($this->owner)->post($base, ['name' => 'Room 5', 'area' => $this->shared->area->slug, 'address' => 'Level 2', 'fee' => 800, 'slot_minutes' => 15, 'daily_limit' => 30, 'advance_days' => 7, 'auto_confirm' => true, 'schedule' => $schedule])
        ->assertSessionHasNoErrors();

    $chamber = Chamber::query()->where('name', 'Room 5')->sole();
    expect($chamber->organization_id)->toBe($this->organization->id)->and($chamber->doctor_id)->toBe($this->doctor->id);

    $this->post('/org/appointments', orgBooking($chamber))->assertSessionHasNoErrors();
    $this->patch("{$base}/{$this->shared->id}/active", ['active' => false])->assertNotFound();
    $this->delete("{$base}/{$this->private->id}")->assertNotFound();
});

it('gives staff exactly the permissions picked for them', function (): void {
    $limited = frontDesk($this->organization, ['appointments.view']);

    $this->actingAs($limited)->get('/org/appointments')->assertOk();
    $this->post('/org/appointments', orgBooking($this->shared))->assertForbidden();
    $this->get('/org/doctors')->assertInertia(fn (Assert $page) => $page->where('panel.organization.permissions', ['appointments.view']));

    $member = OrganizationMember::query()->where('user_id', $limited->id)->sole();
    $this->actingAs($this->owner)->patch("/org/staff/{$member->id}", ['role' => 'reception', 'permissions' => ['appointments.view', 'appointments.manage']])->assertSessionHasNoErrors();
    $this->actingAs($limited)->post('/org/appointments', orgBooking($this->shared, ['status' => 'pending']))->assertSessionHasNoErrors()->assertRedirect();
    $this->patch('/org/appointments/'.Appointment::query()->sole()->id.'/status', ['status' => 'confirmed'])->assertForbidden();
});

it('stops staff from handing out more access than they have', function (): void {
    $manager = frontDesk($this->organization, ['staff.manage', 'appointments.view'], OrgRole::Manager);
    $desk = frontDesk($this->organization, ['appointments.view']);
    $admin = frontDesk($this->organization, null, OrgRole::Admin);
    $id = fn (User $user): int => OrganizationMember::query()->where('user_id', $user->id)->sole()->id;

    $this->actingAs($manager);
    $this->patch("/org/staff/{$id($desk)}", ['role' => 'admin'])->assertSessionHasErrors('role');
    $this->patch("/org/staff/{$id($desk)}", ['role' => 'reception', 'permissions' => ['billing.manage']])->assertSessionHasErrors('role');
    $this->patch("/org/staff/{$id($admin)}", ['role' => 'viewer'])->assertSessionHasErrors('role');
    $this->delete("/org/staff/{$id($admin)}")->assertSessionHasErrors('role');
    $this->patch("/org/staff/{$id($manager)}", ['role' => 'admin'])->assertSessionHasErrors('role');

    expect(OrganizationMember::query()->find($id($manager))->permissions)->toBe(['staff.manage', 'appointments.view']);
});

it('shows every doctor with a serial today on one screen, without patient names', function (): void {
    $second = Doctor::factory()->create(['user_id' => User::factory()->create()->id]);
    $room = Chamber::factory()->create(['doctor_id' => $second->id, 'organization_id' => $this->organization->id]);
    Chamber::factory()->create(['doctor_id' => $second->id, 'organization_id' => $this->organization->id]);
    OrganizationDoctor::query()->create([
        'organization_id' => $this->organization->id, 'doctor_id' => $second->id, 'status' => MembershipStatus::Active, 'joined_at' => now(), 'appointments_enabled' => true,
    ]);
    $this->actingAs(frontDesk($this->organization));

    foreach ([$this->shared, $room] as $chamber) {
        $this->post('/org/appointments', orgBooking($chamber))->assertSessionHasNoErrors();
    }

    Appointment::factory()->create(['doctor_id' => $this->doctor->id, 'chamber_id' => $this->private->id, 'date' => today(), 'status' => 'confirmed', 'serial' => 1]);
    $this->post("/org/appointments/queue/{$room->id}/next")->assertSessionHasNoErrors();
    $url = $this->get('/org/appointments/queue')->inertiaProps('screenUrl');
    auth()->logout();

    $this->get($url)->assertOk()->assertSee($this->organization->name)->assertDontSee('Rahela Khatun');
    $rows = $this->getJson("{$url}/state")->assertOk()->assertDontSee('Rahela Khatun')->json();

    expect(array_column($rows, 'id'))->toBe([$this->shared->id, $room->id])
        ->and(array_column($rows, 'now'))->toBe([null, 1])
        ->and($rows[0]['next'])->toBe([1])
        ->and($rows[1]['doctor'])->toBe($second->fullName());
});

it('closes the old screen link when a new one is made or the organization is suspended', function (): void {
    $this->actingAs(frontDesk($this->organization));
    $old = $this->get('/org/appointments/queue')->inertiaProps('screenUrl');
    $this->post('/org/appointments/queue/screen')->assertSessionHasNoErrors();
    $new = $this->get('/org/appointments/queue')->inertiaProps('screenUrl');

    $this->get($old)->assertNotFound();
    $this->get($new)->assertOk();

    $this->organization->update(['status' => 'suspended']);
    $this->get("{$new}/state")->assertNotFound();
});
