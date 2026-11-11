<?php

declare(strict_types=1);

use App\Modules\Appointments\Models\Appointment;
use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Chambers\Database\Factories\ChamberFactory;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Models\Doctor;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

function switchableDoctor(array $chamber = []): array
{
    $user = User::factory()->create();
    $doctor = Doctor::factory()->create(['user_id' => $user->id, 'slug' => 'dr-switch']);
    $chamber = Chamber::factory()->create([
        'doctor_id' => $doctor->id,
        'name' => 'Switch Clinic',
        'schedule' => ChamberFactory::schedule([], '00:00', '23:59'),
        ...$chamber,
    ]);

    return [$user, $doctor, $chamber];
}

function switchPayload(Chamber $chamber): array
{
    return [
        'chamber_id' => $chamber->id,
        'date' => CarbonImmutable::now()->addDay()->toDateString(),
        'patient_name' => 'Karim Uddin',
        'patient_phone' => '+880 1712-345678',
        'patient_gender' => 'male',
        'patient_age' => 40,
    ];
}

beforeEach(function (): void {
    $this->seed(CatalogSeeder::class);
});

it('shows the booking options only while the doctor accepts appointments', function (): void {
    [, $doctor, $chamber] = switchableDoctor();

    $this->get('/doctors/dr-switch')->assertOk()->assertSee('dr-switch/book', false);
    $this->get('/doctors')->assertOk()->assertSee('dr-switch/book', false);
    $this->get('/doctors/dr-switch/book')->assertOk();
    $this->getJson("/api/v1/chambers/{$chamber->id}/availability")->assertOk();

    $doctor->update(['accepts_appointments' => false]);

    $this->get('/doctors/dr-switch')->assertOk()->assertDontSee('dr-switch/book', false);
    $this->get('/doctors')->assertOk()->assertSee('dr-switch', false)->assertDontSee('dr-switch/book', false);
    $this->get('/doctors/dr-switch/book')->assertRedirect(url('/doctors/dr-switch'));
    $this->getJson("/api/v1/chambers/{$chamber->id}/availability")->assertNotFound();
    $this->postJson('/api/v1/appointments', switchPayload($chamber))->assertUnprocessable()->assertJsonValidationErrors('chamber_id');
    expect(Appointment::query()->count())->toBe(0);

    $doctor->update(['accepts_appointments' => true]);
    $this->postJson('/api/v1/appointments', switchPayload($chamber))->assertCreated();
});

it('keeps a switched off chamber out of the public site and booking', function (): void {
    [$user, $doctor, $chamber] = switchableDoctor();
    $other = Chamber::factory()->create(['doctor_id' => $doctor->id, 'name' => 'Second Clinic', 'schedule' => ChamberFactory::schedule([], '00:00', '23:59')]);

    $this->get('/doctors/dr-switch')->assertSee('Switch Clinic')->assertSee('Second Clinic');

    $chamber->update(['is_active' => false]);

    $this->get('/doctors/dr-switch')->assertDontSee('Switch Clinic')->assertSee('Second Clinic');
    $this->getJson("/api/v1/chambers/{$chamber->id}/availability")->assertNotFound();
    $this->postJson('/api/v1/appointments', switchPayload($chamber))->assertUnprocessable()->assertJsonValidationErrors('chamber_id');
    $this->getJson("/api/v1/chambers/{$other->id}/availability")->assertOk();

    $this->actingAs($user)->post('/dashboard/appointments', [
        'chamber_id' => $chamber->id,
        'date' => CarbonImmutable::now()->addDay()->toDateString(),
        'patient_name' => 'Walk In',
        'patient_phone' => '01711111111',
        'patient_gender' => 'male',
        'patient_age' => 30,
    ])->assertSessionHasErrors('chamber_id');
});

it('lets the doctor switch appointments from the settings page', function (): void {
    [$user, $doctor] = switchableDoctor();

    $this->actingAs($user)->get('/dashboard/settings')->assertInertia(fn (Assert $page) => $page
        ->component('Dashboard/Settings/Index')->where('settings.accepts_appointments', true));

    $this->actingAs($user)->put('/dashboard/settings', ['accepts_appointments' => false])->assertRedirect()->assertSessionHas('success');
    expect($doctor->refresh()->accepts_appointments)->toBeFalse();

    $this->actingAs($user)->put('/dashboard/settings', [])->assertSessionHasErrors('accepts_appointments');

    $this->actingAs($user)->put('/dashboard/settings', ['accepts_appointments' => true])->assertRedirect();
    expect($doctor->refresh()->accepts_appointments)->toBeTrue();

    $assistant = User::factory()->role(UserRole::Assistant)->create();
    $this->actingAs($assistant)->get('/dashboard/settings')->assertForbidden();
});

it('lets the doctor switch a chamber on and off and only their own', function (): void {
    [$user, , $chamber] = switchableDoctor();
    [, , $foreign] = [null, null, Chamber::factory()->create()];

    $this->actingAs($user)->patch("/dashboard/chambers/{$chamber->id}/active", ['active' => false])->assertRedirect();
    expect($chamber->refresh()->is_active)->toBeFalse();

    $this->actingAs($user)->get('/dashboard/chambers')->assertInertia(fn (Assert $page) => $page->where('chambers.0.is_active', false));

    $this->actingAs($user)->patch("/dashboard/chambers/{$chamber->id}/active", ['active' => true])->assertRedirect();
    expect($chamber->refresh()->is_active)->toBeTrue();

    $this->actingAs($user)->patch("/dashboard/chambers/{$chamber->id}/active", [])->assertSessionHasErrors('active');
    $this->actingAs($user)->patch("/dashboard/chambers/{$foreign->id}/active", ['active' => false])->assertNotFound();
    expect($foreign->refresh()->is_active)->toBeTrue();
});
