<?php

declare(strict_types=1);

use App\Modules\Appointments\Models\Appointment;
use App\Modules\Assistants\Models\Assistant;
use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Catalog\Models\Area;
use App\Modules\Catalog\Models\Specialty;
use App\Modules\Chambers\Database\Factories\ChamberFactory;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Enums\DoctorStatus;
use App\Modules\Doctors\Models\Doctor;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

function doctorWithChamber(): array
{
    $user = User::factory()->create();
    $doctor = Doctor::factory()->create(['user_id' => $user->id]);
    $chamber = Chamber::factory()->create([
        'doctor_id' => $doctor->id,
        'schedule' => ChamberFactory::schedule([], '00:00', '23:59'),
        'fee' => 700,
    ]);

    return [$user, $doctor, $chamber];
}

function chamberPayload(array $overrides = []): array
{
    return [
        'name' => 'New Clinic',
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

function profilePayload(Doctor $doctor, array $overrides = []): array
{
    return [
        'title' => 'Dr.',
        'first_name' => 'Updated',
        'last_name' => 'Name',
        'specialty' => Specialty::query()->where('slug', 'neurology')->value('slug'),
        'degrees' => 'MBBS, MD',
        'headline' => 'A fresh headline',
        'bio' => 'A longer biography.',
        'email' => 'updated@example.com',
        'phone' => '01812345678',
        'registration_number' => 'A-999',
        'years_of_experience' => 12,
        'languages' => ['Bangla'],
        'services' => ['Consultation', 'EEG'],
        'education' => [['degree' => 'MBBS', 'institution' => 'DMC', 'country' => 'Bangladesh', 'year' => 2010]],
        'experience' => [['role' => 'Consultant', 'organization' => 'Clinic', 'startYear' => 2015, 'endYear' => null]],
        'social' => ['facebook' => '', 'youtube' => '', 'website' => 'https://example.com', 'linkedin' => ''],
        'bn' => ['full_name' => 'ডা. আপডেট', 'headline' => 'শিরোনাম', 'bio' => 'জীবনী', 'services' => ['পরামর্শ']],
        ...$overrides,
    ];
}

beforeEach(function (): void {
    $this->seed(CatalogSeeder::class);
});

it('registers a doctor with only the basics, pending and awaiting verification', function (): void {
    $this->post('/register', [
        'title' => 'Prof. Dr.',
        'full_name' => 'Nadia Rahman Karim',
        'email' => 'nadia@example.com',
        'phone' => '01912345678',
        'gender' => 'female',
        'doctor_type' => 'medical',
        'registration_number' => 'A-1234',
        'password' => 'secret-pass',
        'password_confirmation' => 'secret-pass',
    ])->assertRedirect('/register/verify');

    $doctor = Doctor::query()->where('slug', 'dr-nadia-rahman-karim')->first();

    expect($doctor->status)->toBe(DoctorStatus::Pending)
        ->and($doctor->first_name)->toBe('Nadia Rahman')
        ->and($doctor->last_name)->toBe('Karim')
        ->and($doctor->gender)->toBe('female')
        ->and($doctor->specialty_id)->toBeNull()
        ->and($doctor->degrees)->toBe('')
        ->and($doctor->user->role)->toBe(UserRole::Doctor)
        ->and($doctor->title)->toBe('Prof. Dr.')
        ->and($doctor->user->name)->toBe('Prof. Dr. Nadia Rahman Karim')
        ->and($doctor->user->hasVerifiedContacts())->toBeFalse();

    $this->assertAuthenticated();
    $this->get('/doctors/dr-nadia-rahman-karim')->assertNotFound();
});

it('accepts a six character password and rejects a shorter one', function (): void {
    $payload = [
        'title' => 'Dr.', 'full_name' => 'Nadia Karim', 'email' => 'n@example.com', 'phone' => '01912345678', 'gender' => 'female',
        'doctor_type' => 'medical', 'registration_number' => 'A-9', 'password' => 'abc12', 'password_confirmation' => 'abc12',
    ];

    $this->post('/register', $payload)->assertSessionHasErrors('password');

    $this->post('/register', [...$payload, 'password' => 'abc123', 'password_confirmation' => 'abc123'])->assertRedirect('/register/verify');
});

it('validates the registration fields', function (): void {
    $this->post('/register', [])->assertSessionHasErrors(['title', 'full_name', 'email', 'phone', 'gender', 'doctor_type', 'registration_number', 'password']);

    $this->post('/register', [
        'title' => 'Dr.',
        'title' => 'Dr.', 'full_name' => 'Nadia Karim', 'email' => 'n@example.com', 'phone' => '01912345678', 'gender' => 'female',
        'doctor_type' => 'medical', 'registration_number' => 'A-1', 'password' => 'secret-pass', 'password_confirmation' => 'different',
    ])->assertSessionHasErrors('password');
});

it('registers a doctor through the api and returns a token', function (): void {
    $this->postJson('/api/v1/doctor/register', [
        'title' => 'Dr.',
        'full_name' => 'Api Doctor',
        'email' => 'apidoc@example.com',
        'phone' => '01612345678',
        'gender' => 'male',
        'doctor_type' => 'medical',
        'registration_number' => 'A-4321',
        'password' => 'secret-pass',
        'password_confirmation' => 'secret-pass',
    ])->assertCreated()->assertJsonPath('data.user.role', 'doctor')->assertJsonStructure(['data' => ['token']]);

    $this->postJson('/api/v1/doctor/register', [])->assertUnprocessable();
});

it('renders the overview with stats and todays appointments', function (): void {
    [$user, , $chamber] = doctorWithChamber();
    Appointment::factory()->create(['chamber_id' => $chamber->id, 'date' => CarbonImmutable::now()->toDateString()]);

    $this->actingAs($user)->get('/dashboard')->assertInertia(fn (Assert $page) => $page
        ->component('Dashboard/Overview')
        ->where('stats.today', 1)
        ->where('stats.pending', 1)
        ->has('overview.schedule', 1));
});

it('exposes dashboard metrics, requests and alerts on the overview', function (): void {
    [$user, , $chamber] = doctorWithChamber();
    Appointment::factory()->create(['chamber_id' => $chamber->id, 'date' => CarbonImmutable::now()->addDay()->toDateString(), 'status' => 'pending']);
    $chamber->update(['is_active' => false]);

    $this->actingAs($user)->get('/dashboard')->assertInertia(fn (Assert $page) => $page
        ->component('Dashboard/Overview')
        ->has('overview.requests', 1)
        ->where('overview.metrics.upcoming.value', 1)
        ->where('overview.metrics.reviews', 0)
        ->where('overview.alerts', fn ($alerts) => collect($alerts)->pluck('kind')->contains('sms') && collect($alerts)->pluck('kind')->contains('chamber')));
});

it('builds the appointment trend and cancelled metric for the overview', function (): void {
    [$user, , $chamber] = doctorWithChamber();
    $today = CarbonImmutable::now()->toDateString();
    Appointment::factory()->create(['chamber_id' => $chamber->id, 'date' => $today, 'status' => 'completed']);
    Appointment::factory()->create(['chamber_id' => $chamber->id, 'date' => $today, 'status' => 'cancelled']);

    $this->actingAs($user)->get('/dashboard')->assertInertia(fn (Assert $page) => $page
        ->has('overview.trend', 30)
        ->where('overview.trend.29.total', 1)
        ->where('overview.metrics.today.value', 1)
        ->where('overview.schedule.0.status', 'completed')
        ->has('overview.schedule', 1));
});

it('groups unique patients by gender and age range for the overview', function (): void {
    [$user, , $chamber] = doctorWithChamber();
    $today = CarbonImmutable::now()->toDateString();
    Appointment::factory()->create(['chamber_id' => $chamber->id, 'date' => $today, 'patient_name' => 'Rina', 'patient_phone' => '01711111111', 'patient_gender' => 'female', 'patient_age' => 28, 'patient_dob' => null]);
    Appointment::factory()->create(['chamber_id' => $chamber->id, 'date' => $today, 'patient_name' => 'Rina', 'patient_phone' => '01711111111', 'patient_gender' => 'female', 'patient_age' => 28, 'patient_dob' => null]);
    Appointment::factory()->create(['chamber_id' => $chamber->id, 'date' => $today, 'patient_name' => 'Karim', 'patient_phone' => '01722222222', 'patient_gender' => 'male', 'patient_age' => 8, 'patient_dob' => null]);

    $this->actingAs($user)->get('/dashboard')->assertInertia(fn (Assert $page) => $page
        ->where('overview.demographics.total', 2)
        ->where('overview.demographics.gender.female', 1)
        ->where('overview.demographics.gender.male', 1)
        ->where('overview.demographics.ages.0.male', 1)
        ->where('overview.demographics.ages.2.female', 1));
});

it('manages appointments from the dashboard', function (): void {
    [$user, , $chamber] = doctorWithChamber();
    $payload = [
        'chamber_id' => $chamber->id,
        'date' => CarbonImmutable::now()->addDay()->toDateString(),
        'patient_name' => 'Rubel Hossain',
        'patient_phone' => '01711111111',
        'patient_gender' => 'male',
        'patient_age' => 33,
        'status' => 'confirmed',
    ];

    $this->actingAs($user)->post('/dashboard/appointments', $payload)->assertRedirect(route('dashboard.appointments.index'));

    $appointment = Appointment::query()->firstOrFail();
    expect($appointment->serial)->toBe(1)->and($appointment->source)->toBe('dashboard');

    $this->actingAs($user)->get('/dashboard/appointments?view=upcoming')->assertInertia(fn (Assert $page) => $page
        ->component('Dashboard/Appointments/Index')
        ->has('appointments', 1)
        ->where('appointments.0.patient_name', 'Rubel Hossain'));

    $this->actingAs($user)->get("/dashboard/appointments/{$appointment->id}/edit")->assertInertia(fn (Assert $page) => $page
        ->component('Dashboard/Appointments/Form')->where('appointment.reference', $appointment->reference));

    $this->actingAs($user)->put("/dashboard/appointments/{$appointment->id}", [...$payload, 'patient_name' => 'Rubel H.', 'status' => 'confirmed'])
        ->assertRedirect();
    expect($appointment->refresh()->patient_name)->toBe('Rubel H.')->and($appointment->serial)->toBe(1);

    $this->actingAs($user)->patch("/dashboard/appointments/{$appointment->id}/status", ['status' => 'completed'])->assertRedirect();
    expect($appointment->refresh()->status->value)->toBe('completed');

    $this->actingAs($user)->patch("/dashboard/appointments/{$appointment->id}/status", ['status' => 'nonsense'])->assertSessionHasErrors('status');
});

it('updates the profile, translation, index and photo', function (): void {
    Storage::fake('public');
    [$user, $doctor] = doctorWithChamber();

    $this->actingAs($user)->get('/dashboard/profile')->assertInertia(fn (Assert $page) => $page
        ->component('Dashboard/Profile/Edit')->has('specialties')->where('profile.slug', $doctor->slug));

    $this->actingAs($user)->put('/dashboard/profile', profilePayload($doctor))->assertSessionHasNoErrors();

    $doctor->refresh()->load('translations', 'specialty');
    expect($doctor->first_name)->toBe('Updated')
        ->and($doctor->specialty->slug)->toBe('neurology')
        ->and($doctor->translations->first()->full_name)->toBe('ডা. আপডেট')
        ->and($doctor->search_text)->toContain('Updated')->toContain('EEG');

    $this->actingAs($user)->put('/dashboard/profile', profilePayload($doctor, ['bn' => null, 'specialty' => 'nope']))
        ->assertSessionHasErrors('specialty');

    $this->actingAs($user)->put('/dashboard/profile', profilePayload($doctor, ['bn' => null]))->assertSessionHasNoErrors();
    expect($doctor->translations()->count())->toBe(0);

    $this->actingAs($user)->post('/dashboard/profile/photo', ['photo' => UploadedFile::fake()->image('me.jpg', 300, 300)])->assertSessionHasNoErrors();
    expect($doctor->refresh()->profile_photo_url)->toContain('/storage/doctors/');

    $this->actingAs($user)->post('/dashboard/profile/photo', ['photo' => UploadedFile::fake()->create('x.pdf', 10)])->assertSessionHasErrors('photo');
});

it('manages chambers with derived coordinates and guard rails', function (): void {
    [$user, $doctor, $existing] = doctorWithChamber();

    $this->actingAs($user)->post('/dashboard/chambers', chamberPayload())->assertSessionHasNoErrors();

    $created = Chamber::query()->where('name', 'New Clinic')->firstOrFail();
    $gulshan = Area::query()->where('slug', 'gulshan')->first();

    expect($created->area_id)->toBe($gulshan->id)
        ->and($created->latitude)->toBe($gulshan->latitude)
        ->and($doctor->refresh()->min_fee)->toBe(700)
        ->and($doctor->search_text)->toContain('New Clinic');

    $this->actingAs($user)->put("/dashboard/chambers/{$created->id}", chamberPayload(['fee' => 400]))->assertSessionHasNoErrors();
    expect($doctor->refresh()->min_fee)->toBe(400);

    $this->actingAs($user)->post('/dashboard/chambers', chamberPayload(['area' => 'missing']))->assertSessionHasErrors('area');
    $this->actingAs($user)->post('/dashboard/chambers', chamberPayload(['schedule' => []]))->assertSessionHasErrors('schedule');

    Appointment::factory()->create(['chamber_id' => $existing->id]);
    $this->actingAs($user)->delete("/dashboard/chambers/{$existing->id}")->assertSessionHasErrors('chamber');
    $this->actingAs($user)->delete("/dashboard/chambers/{$created->id}")->assertSessionHasNoErrors();
    expect(Chamber::query()->whereKey($created->id)->exists())->toBeFalse();

    $this->actingAs($user)->delete("/dashboard/chambers/{$existing->id}")->assertSessionHasErrors('chamber');
});

it('creates assistants who only see their assigned chambers', function (): void {
    [$user, $doctor, $first] = doctorWithChamber();
    $second = Chamber::factory()->create(['doctor_id' => $doctor->id, 'schedule' => ChamberFactory::schedule([], '00:00', '23:59')]);
    $other = Chamber::factory()->create();

    Appointment::factory()->create(['chamber_id' => $first->id, 'date' => CarbonImmutable::now()->toDateString()]);
    Appointment::factory()->create(['chamber_id' => $second->id, 'date' => CarbonImmutable::now()->toDateString()]);

    $this->actingAs($user)->post('/dashboard/assistants', [
        'name' => 'Sabbir',
        'email' => 'sabbir@example.com',
        'phone' => '01512345678',
        'password' => 'secret-pass',
        'chamber_ids' => [$first->id],
    ])->assertSessionHasNoErrors();

    $assistantUser = User::query()->where('email', 'sabbir@example.com')->firstOrFail();
    expect($assistantUser->role)->toBe(UserRole::Assistant);

    $this->actingAs($user)->post('/dashboard/assistants', [
        'name' => 'Intruder', 'email' => 'x@example.com', 'phone' => '01512345679', 'password' => 'secret-pass', 'chamber_ids' => [$other->id],
    ])->assertSessionHasErrors('chamber_ids');

    $this->actingAs($assistantUser)->get('/dashboard/appointments')->assertInertia(fn (Assert $page) => $page
        ->has('appointments', 1)
        ->has('chambers', 1));

    $this->actingAs($assistantUser)->get('/dashboard')->assertRedirect(route('dashboard.appointments.index'));
    $this->actingAs($assistantUser)->get('/dashboard/profile')->assertForbidden();
    $this->actingAs($assistantUser)->get('/dashboard/chambers')->assertForbidden();
    $this->actingAs($assistantUser)->get('/dashboard/assistants')->assertForbidden();
    $this->actingAs($assistantUser)->get('/api/v1/doctor/appointments')->assertOk();

    $assistant = Assistant::query()->firstOrFail();
    $this->actingAs($user)->put("/dashboard/assistants/{$assistant->id}", [
        'name' => 'Sabbir H', 'email' => 'sabbir@example.com', 'phone' => '01512345678', 'chamber_ids' => [$first->id, $second->id],
    ])->assertSessionHasNoErrors();
    expect($assistant->chambers()->count())->toBe(2);

    $this->actingAs($user)->delete("/dashboard/assistants/{$assistant->id}");
    expect(User::query()->where('email', 'sabbir@example.com')->exists())->toBeFalse();
});

it('renders the chamber create page without the chambers list', function (): void {
    [$user, $doctor] = doctorWithChamber();

    $this->actingAs($user)->get('/dashboard/chambers/create')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Dashboard/Chambers/Create')
        ->has('areas')
        ->has('hospitals')
        ->where('doctor.id', $doctor->id)
        ->missing('chambers')
        ->missing('chamber'));

    expect(route('dashboard.chambers.create', absolute: false))->toBe('/dashboard/chambers/create');
});

it('renders the chamber details page with the chamber in the list shape', function (): void {
    [$user, $doctor, $chamber] = doctorWithChamber();

    $this->actingAs($user)->get("/dashboard/chambers/{$chamber->id}")->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Dashboard/Chambers/Show')
        ->has('areas')
        ->has('hospitals')
        ->where('doctor.id', $doctor->id)
        ->where('chamber.id', $chamber->id)
        ->where('chamber.name', $chamber->name)
        ->where('chamber.fee', 700)
        ->has('chamber.area')
        ->has('chamber.schedule')
        ->missing('chambers'));

    $listed = $this->actingAs($user)->get('/dashboard/chambers')->viewData('page')['props']['chambers'][0];
    $shown = $this->actingAs($user)->get("/dashboard/chambers/{$chamber->id}")->viewData('page')['props']['chamber'];

    expect(json_decode(json_encode($shown), true))->toEqual(json_decode(json_encode($listed), true));
});

it('returns 404 when showing a chamber of another doctor or a missing chamber', function (): void {
    [$user] = doctorWithChamber();
    $foreign = Chamber::factory()->create();

    $this->actingAs($user)->get("/dashboard/chambers/{$foreign->id}")->assertNotFound();
    $this->actingAs($user)->get('/dashboard/chambers/999999')->assertNotFound();
});

it('redirects guests away from the chamber create and details pages', function (): void {
    [, , $chamber] = doctorWithChamber();

    $this->get('/dashboard/chambers/create')->assertRedirect('/login');
    $this->get("/dashboard/chambers/{$chamber->id}")->assertRedirect('/login');
});

it('redirects to the details page of the chamber it just created', function (): void {
    [$user] = doctorWithChamber();

    $response = $this->actingAs($user)->post('/dashboard/chambers', chamberPayload())->assertSessionHasNoErrors();

    $created = Chamber::query()->where('name', 'New Clinic')->firstOrFail();

    $response->assertRedirect(route('dashboard.chambers.show', $created->id))->assertSessionHas('success');
    expect(route('dashboard.chambers.show', $created->id, absolute: false))->toBe("/dashboard/chambers/{$created->id}");

    $this->actingAs($user)->get("/dashboard/chambers/{$created->id}")->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Dashboard/Chambers/Show')
        ->where('chamber.id', $created->id));
});

it('filters appointments by a date range regardless of the selected view', function (): void {
    [$user, , $chamber] = doctorWithChamber();
    $today = CarbonImmutable::now();

    foreach ([-10, -3, 0, 2, 9] as $offset) {
        Appointment::factory()->create(['chamber_id' => $chamber->id, 'date' => $today->addDays($offset)->toDateString()]);
    }

    $from = $today->subDays(3)->toDateString();
    $to = $today->addDays(2)->toDateString();

    $this->actingAs($user)->get("/dashboard/appointments?view=today&from={$from}&to={$to}")
        ->assertInertia(fn (Assert $page) => $page
            ->has('appointments', 3)
            ->where('filters.from', $from)
            ->where('filters.to', $to));

    $this->actingAs($user)->get("/dashboard/appointments?from={$from}")
        ->assertInertia(fn (Assert $page) => $page->has('appointments', 4));

    $this->actingAs($user)->get("/dashboard/appointments?to={$from}")
        ->assertInertia(fn (Assert $page) => $page->has('appointments', 2));

    $this->actingAs($user)->get("/dashboard/appointments?from={$to}&to={$from}")
        ->assertInertia(fn (Assert $page) => $page->has('appointments', 3));

    $this->actingAs($user)->get('/dashboard/appointments?view=all&from=not-a-date')->assertSessionHasErrors('from');
});
