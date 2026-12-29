<?php

use App\Modules\Ai\Assistant\Tools\ToolContext;
use App\Modules\Ai\Assistant\Tools\ToolRegistry;
use App\Modules\Appointments\Services\AppointmentService;
use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Billing\Services\DoctorAccess;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Catalog\Models\Specialty;
use App\Modules\Chambers\Database\Factories\ChamberFactory;
use App\Modules\Chambers\Enums\Weekday;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Enums\DoctorStatus;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Doctors\Services\DoctorAdminService;
use Inertia\Testing\AssertableInertia as Assert;

function closedWeek(): array
{
    return ChamberFactory::schedule(array_column(Weekday::cases(), 'value'));
}

function unclaimedDoctor(array $doctor = [], array $chamber = []): Doctor
{
    $doctor = Doctor::factory()->unclaimed()->create(['slug' => 'dr-imported', 'first_name' => 'Imported', 'last_name' => 'Person', ...$doctor]);
    Chamber::factory()->create(['doctor_id' => $doctor->id, 'name' => 'Town Clinic', 'phone' => '01711 000111', 'fee' => null, 'schedule' => closedWeek(), ...$chamber]);

    return $doctor;
}

function unclaimedChamberPayload(Chamber $chamber, array $overrides = []): array
{
    return [
        'name' => $chamber->name,
        'area' => $chamber->area->slug,
        'address' => $chamber->address,
        'phone' => '01711000222',
        'fee' => null,
        'slot_minutes' => 15,
        'daily_limit' => 40,
        'advance_days' => 10,
        'auto_confirm' => false,
        'schedule' => array_map(fn (array $day): array => [...$day, 'sessions' => [['opens_at' => '17:00', 'closes_at' => '21:00', 'limit' => 20]]], closedWeek()),
        ...$overrides,
    ];
}

beforeEach(function (): void {
    $this->seed(CatalogSeeder::class);
});

it('shows a call button and a clear note instead of booking, rating and reviews', function (): void {
    unclaimedDoctor(chamber: ['hours_note' => 'Evening, except Friday']);

    $this->withUnencryptedCookie('locale', 'en')->get('/doctors/dr-imported')->assertOk()
        ->assertSee('The doctor does not run this profile')
        ->assertSee('href="tel:01711000111"', false)
        ->assertSee('Evening, except Friday')
        ->assertSee('Not known')
        ->assertDontSee('/doctors/dr-imported/book', false)
        ->assertDontSee('Write a review')
        ->assertDontSee('Years of practice')
        ->assertDontSee('priceRange', false);
});

it('keeps the page of a doctor with an account as it was', function (): void {
    $doctor = Doctor::factory()->create(['slug' => 'dr-own']);
    Chamber::factory()->create(['doctor_id' => $doctor->id, 'fee' => 800]);

    $this->withUnencryptedCookie('locale', 'en')->get('/doctors/dr-own')->assertOk()
        ->assertDontSee('The doctor does not run this profile')
        ->assertSee('/doctors/dr-own/book', false)
        ->assertSee('Write a review')
        ->assertSee('Years of practice');
});

it('cannot be booked or reviewed', function (): void {
    $doctor = unclaimedDoctor(chamber: ['fee' => 500, 'schedule' => ChamberFactory::schedule([])]);

    $this->get('/doctors/dr-imported/book')->assertRedirect('/doctors/dr-imported');
    $this->postJson('/api/v1/appointments', [
        'chamber_id' => $doctor->chambers()->value('id'),
        'date' => now()->addDay()->toDateString(),
        'patient_name' => 'Rahim',
        'patient_phone' => '01711223344',
        'patient_gender' => 'male',
    ])->assertUnprocessable();
    $this->postJson('/api/v1/doctors/dr-imported/reviews/code', ['phone' => '01711223344'])->assertNotFound();
    $this->postJson('/api/v1/doctors/dr-imported/reviews', ['patient_name' => 'Rahim', 'phone' => '01711223344', 'rating' => 5, 'code' => '123456'])->assertNotFound();
});

it('tells the apps that nobody runs the profile and which number to call', function (): void {
    unclaimedDoctor();

    $this->getJson('/api/v1/doctors')->assertOk()
        ->assertJsonPath('data.0.is_claimed', false)
        ->assertJsonPath('data.0.accepts_appointments', false)
        ->assertJsonPath('data.0.call_phone', '01711 000111')
        ->assertJsonPath('data.0.min_fee', null);

    $this->getJson('/api/v1/doctors/dr-imported')->assertOk()
        ->assertJsonPath('data.is_claimed', false)
        ->assertJsonPath('data.chambers.0.fee', null);
});

it('lists doctors with an account first and keeps imported ones off the newest list', function (string $sort): void {
    unclaimedDoctor(['years_of_experience' => 40, 'min_fee' => 100, 'published_at' => now()->addMinute()]);
    Doctor::factory()->create(['slug' => 'dr-own', 'rating' => 0, 'reviews_count' => 0, 'years_of_experience' => 1, 'min_fee' => 900]);

    $slugs = collect($this->getJson("/api/v1/doctors?sort={$sort}")->assertOk()->json('data'))->pluck('slug')->all();
    expect($slugs)->toBe(['dr-own', 'dr-imported'])
        ->and(collect($this->get('/')->viewData('newest'))->pluck('slug')->all())->toBe(['dr-own']);
})->with(['rating', 'experience', 'fee']);

it('makes the assistant send patients to the chamber phone', function (): void {
    unclaimedDoctor();
    $call = fn (string $tool, array $arguments): string => json_encode(app(ToolRegistry::class)->call($tool, $arguments, new ToolContext('en'))->toArray());

    expect($call('check_availability', ['slug' => 'dr-imported']))->toContain('01711 000111')->toContain('call the chamber')->toContain('"open_for_appointments":false')
        ->and($call('get_doctor', ['slug' => 'dr-imported']))->toContain('"run_by_doctor":false')
        ->and($call('search_doctors', ['name' => 'nobody-with-this-name']))->not->toContain('dr-imported');
});

it('lets an admin find, publish and correct an imported doctor without a fee', function (): void {
    $doctor = unclaimedDoctor(chamber: ['hours_note' => 'Evening']);
    Doctor::factory()->create();
    $this->actingAs(User::factory()->role(UserRole::Admin)->create());

    $this->get('/admin/doctors?status=unclaimed')->assertInertia(fn (Assert $page) => $page
        ->has('doctors.data', 1)->where('doctors.data.0.slug', 'dr-imported')->where('doctors.data.0.isUnclaimed', true));

    $this->patch("/admin/doctors/{$doctor->id}/status", ['status' => 'suspended'])->assertSessionHasNoErrors();
    $this->patch("/admin/doctors/{$doctor->id}/status", ['status' => 'published'])->assertSessionHasNoErrors();
    expect($doctor->refresh()->status)->toBe(DoctorStatus::Published);

    $this->put("/admin/doctors/{$doctor->id}", [
        'title' => 'Dr.', 'first_name' => 'Corrected', 'last_name' => 'Person', 'specialties' => [Specialty::query()->value('slug')], 'degrees' => 'MBBS',
        'years_of_experience' => 0, 'languages' => [], 'services' => [], 'education' => [], 'experience' => [], 'status' => 'published',
        'social' => ['facebook' => '', 'youtube' => '', 'website' => '', 'linkedin' => ''],
    ])->assertSessionHasNoErrors();
    expect($doctor->refresh())->first_name->toBe('Corrected')->isUnclaimed()->toBeTrue();

    $chamber = $doctor->chambers()->with('area')->sole();
    $url = "/admin/doctors/{$doctor->id}/chambers/{$chamber->id}";

    $this->put($url, unclaimedChamberPayload($chamber))->assertSessionHasNoErrors();
    expect($chamber->refresh())->phone->toBe('01711000222')->fee->toBeNull()->hours_note->toBe('Evening');

    $open = array_map(fn (array $day): array => [...$day, 'is_open' => true], unclaimedChamberPayload($chamber)['schedule']);
    $this->put($url, unclaimedChamberPayload($chamber, ['schedule' => $open]))->assertSessionHasNoErrors();
    expect($chamber->refresh()->hours_note)->toBeNull();
});

it('still needs a fee from a doctor with an account, and no booking opens before that', function (): void {
    $user = User::factory()->create();
    $doctor = unclaimedDoctor(['user_id' => $user->id, 'claimed_at' => now(), 'accepts_appointments' => true], ['schedule' => ChamberFactory::schedule([])]);
    $chamber = $doctor->chambers()->with('area')->sole();

    expect(app(DoctorAccess::class)->gaps($doctor))->toHaveKey('chamber_details')
        ->and(app(AppointmentService::class)->availability($chamber->id))->toBe([]);

    $this->actingAs($user)->putJson("/api/v1/doctor/chambers/{$chamber->id}", unclaimedChamberPayload($chamber))->assertUnprocessable()->assertJsonValidationErrors('fee');
    $this->putJson("/api/v1/doctor/chambers/{$chamber->id}", unclaimedChamberPayload($chamber, ['fee' => 600]))->assertOk();

    expect(app(DoctorAccess::class)->gaps($doctor))->not->toHaveKey('chamber_details');
});

it('does not block the real doctor, and hides the imported copy once the real one is published', function (): void {
    $copy = unclaimedDoctor(['registration_number' => 'A-54321']);
    $other = Doctor::factory()->unclaimed()->create(['registration_number' => 'A-99999']);
    $payload = [
        'title' => 'Dr.', 'full_name' => 'Imported Person', 'email' => 'real@example.com', 'phone' => '01912345678', 'gender' => 'male',
        'doctor_type' => 'medical', 'registration_number' => 'A-54321', 'password' => 'secret-pass', 'password_confirmation' => 'secret-pass',
    ];

    $this->post('/register', $payload)->assertSessionHasNoErrors();
    $real = Doctor::query()->claimed()->sole();
    expect($copy->refresh()->is_listed)->toBeTrue();

    $real->update(['profile_paid_at' => now(), 'registration_number' => 'a 54321']);
    app(DoctorAdminService::class)->setStatus($real, DoctorStatus::Published);

    expect($copy->refresh()->is_listed)->toBeFalse()
        ->and($other->refresh()->is_listed)->toBeTrue()
        ->and($real->refresh()->is_listed)->toBeTrue();

    auth()->logout();
    $this->post('/register', [...$payload, 'email' => 'second@example.com', 'phone' => '01912345679', 'registration_number' => 'a 54321'])
        ->assertSessionHasErrors('registration_number');
});
