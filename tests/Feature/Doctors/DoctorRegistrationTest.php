<?php

use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Catalog\Models\Specialty;
use App\Modules\Doctors\Enums\DoctorType;
use App\Modules\Doctors\Models\Doctor;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

function registrationPayload(array $overrides = []): array
{
    return [
        'title' => 'Dr.',
        'full_name' => 'Nadia Karim',
        'email' => 'nadia@example.com',
        'phone' => '01912345678',
        'gender' => 'female',
        'doctor_type' => 'medical',
        'registration_number' => 'A-1234',
        'password' => 'secret-pass',
        'password_confirmation' => 'secret-pass',
        ...$overrides,
    ];
}

function adminProfilePayload(array $overrides = []): array
{
    return [
        'title' => 'Dr.',
        'first_name' => 'Updated',
        'last_name' => 'Name',
        'specialties' => [Specialty::query()->value('slug')],
        'degrees' => 'MBBS',
        'years_of_experience' => 5,
        'languages' => ['Bangla'],
        'services' => [],
        'education' => [],
        'experience' => [],
        'social' => ['facebook' => '', 'youtube' => '', 'website' => '', 'linkedin' => ''],
        ...$overrides,
    ];
}

beforeEach(function (): void {
    $this->seed(CatalogSeeder::class);
    Storage::fake('local');
    Storage::fake('public');
});

it('shows the registration form inside the public layout with the new fields', function (): void {
    $this->withUnencryptedCookie('locale', 'en')->get('/register')
        ->assertOk()
        ->assertSee(locale_route('join.choose'))
        ->assertSee('Create your doctor account')
        ->assertSee('enctype="multipart/form-data"', false)
        ->assertSee('name="doctor_type" value="medical" required class="peer sr-only" checked', false)
        ->assertSee('name="doctor_type" value="dental"', false)
        ->assertSee('name="bmdc_certificate"', false)
        ->assertSee('JPG, PNG, WEBP or PDF, up to 5 MB.')
        ->assertSee('Already registered?');
});

it('saves the doctor type from the web form', function (string $type): void {
    $this->post('/register', registrationPayload(['doctor_type' => $type]))->assertRedirect('/register/verify');

    expect(Doctor::query()->sole()->type)->toBe(DoctorType::from($type));
})->with(['medical', 'dental']);

it('saves the doctor type from the api', function (string $type): void {
    $this->postJson('/api/v1/doctor/register', registrationPayload(['doctor_type' => $type]))->assertCreated();

    expect(Doctor::query()->sole()->type)->toBe(DoctorType::from($type));
})->with(['medical', 'dental']);

it('rejects a missing or unknown doctor type', function (?string $type): void {
    $payload = registrationPayload(['doctor_type' => $type]);

    $this->post('/register', $payload)->assertSessionHasErrors('doctor_type');
    $this->postJson('/api/v1/doctor/register', $payload)->assertUnprocessable()->assertJsonValidationErrors('doctor_type');

    expect(Doctor::query()->count())->toBe(0);
})->with(['missing' => null, 'unknown' => 'veterinary']);

it('stores the certificate privately when it is sent to the api as multipart', function (UploadedFile $file): void {
    $this->post('/api/v1/doctor/register', registrationPayload(['bmdc_certificate' => $file]), ['Accept' => 'application/json'])->assertCreated();

    $doctor = Doctor::query()->sole();

    expect($doctor->bmdc_certificate_path)->toStartWith("doctors/{$doctor->id}/bmdc/")
        ->and($doctor->toArray())->not->toHaveKey('bmdc_certificate_path')
        ->and(Storage::disk('public')->allFiles())->toBe([]);
    Storage::disk('local')->assertExists($doctor->bmdc_certificate_path);
})->with([
    'image' => fn () => UploadedFile::fake()->image('certificate.png'),
    'pdf at the size limit' => fn () => UploadedFile::fake()->create('certificate.pdf', 5120, 'application/pdf'),
]);

it('stores the certificate from the web form', function (): void {
    $this->post('/register', registrationPayload(['bmdc_certificate' => UploadedFile::fake()->image('certificate.jpg')]))->assertRedirect('/register/verify');

    Storage::disk('local')->assertExists(Doctor::query()->sole()->bmdc_certificate_path);
});

it('registers without a certificate and leaves the path empty', function (): void {
    $this->postJson('/api/v1/doctor/register', registrationPayload())->assertCreated();

    expect(Doctor::query()->sole()->bmdc_certificate_path)->toBeNull()
        ->and(Storage::disk('local')->allFiles())->toBe([]);
});

it('rejects a certificate of the wrong type or over five megabytes', function (UploadedFile $file): void {
    $this->post('/api/v1/doctor/register', registrationPayload(['bmdc_certificate' => $file]), ['Accept' => 'application/json'])
        ->assertUnprocessable()->assertJsonValidationErrors('bmdc_certificate');

    expect(User::query()->count())->toBe(0)
        ->and(Storage::disk('local')->allFiles())->toBe([]);
})->with([
    'wrong type' => fn () => UploadedFile::fake()->create('certificate.txt', 10, 'text/plain'),
    'too large' => fn () => UploadedFile::fake()->create('certificate.pdf', 5121, 'application/pdf'),
]);

it('leaves no account behind when the certificate cannot be stored', function (): void {
    $file = Mockery::mock(UploadedFile::fake()->image('certificate.png'))->makePartial();
    $file->shouldReceive('store')->once()->andReturn(false);

    $this->post('/api/v1/doctor/register', registrationPayload(['bmdc_certificate' => $file]), ['Accept' => 'application/json'])
        ->assertUnprocessable()->assertJsonValidationErrors('bmdc_certificate');

    expect(User::query()->count())->toBe(0)->and(Doctor::query()->count())->toBe(0);
    $this->assertGuest();
});

it('deletes the stored file and the account when the path cannot be saved', function (): void {
    Doctor::updating(function (Doctor $doctor): void {
        throw_if($doctor->isDirty('bmdc_certificate_path'), RuntimeException::class, 'Database is down.');
    });

    $this->post('/api/v1/doctor/register', registrationPayload(['bmdc_certificate' => UploadedFile::fake()->image('certificate.png')]), ['Accept' => 'application/json'])
        ->assertUnprocessable()->assertJsonValidationErrors('bmdc_certificate');

    expect(User::query()->count())->toBe(0)
        ->and(Doctor::query()->count())->toBe(0)
        ->and(Storage::disk('local')->allFiles())->toBe([]);
});

it('lets only an admin open the certificate', function (): void {
    $doctor = Doctor::factory()->create();
    $path = UploadedFile::fake()->image('certificate.png')->store("doctors/{$doctor->id}/bmdc", 'local');
    $doctor->update(['bmdc_certificate_path' => $path]);
    $url = "/admin/doctors/{$doctor->id}/bmdc-certificate";

    $this->get($url)->assertRedirect();
    $this->actingAs(User::factory()->role(UserRole::Doctor)->create())->get($url)->assertForbidden();
    $this->actingAs(User::factory()->role(UserRole::Patient)->create())->get($url)->assertForbidden();

    $response = $this->actingAs(User::factory()->role(UserRole::Admin)->create())->get($url)->assertOk()->assertHeader('Content-Type', 'image/png');
    expect($response->streamedContent())->toBe(Storage::disk('local')->get($path));
});

it('returns not found when the doctor has no certificate or the file is gone', function (): void {
    $admin = User::factory()->role(UserRole::Admin)->create();
    $without = Doctor::factory()->create();
    $missing = Doctor::factory()->create(['bmdc_certificate_path' => 'doctors/1/bmdc/missing.png']);

    $this->actingAs($admin)->get("/admin/doctors/{$without->id}/bmdc-certificate")->assertNotFound();
    $this->actingAs($admin)->get("/admin/doctors/{$missing->id}/bmdc-certificate")->assertNotFound();
    $this->actingAs($admin)->get('/admin/doctors/999999/bmdc-certificate')->assertNotFound();
});

it('shows the type and certificate state to the admin without the storage path', function (): void {
    $admin = User::factory()->role(UserRole::Admin)->create();
    $doctor = Doctor::factory()->dental()->create(['bmdc_certificate_path' => 'doctors/1/bmdc/secret-name.png']);

    $this->actingAs($admin)->get('/admin/doctors')->assertInertia(fn (Assert $page) => $page->where('doctors.data.0.type', 'dental'));
    $this->actingAs($admin)->get("/admin/doctors/{$doctor->id}/edit")
        ->assertDontSee('secret-name')
        ->assertInertia(fn (Assert $page) => $page->where('profile.type', 'dental')->where('has_bmdc_certificate', true));

    $plain = Doctor::factory()->create();
    $this->actingAs($admin)->get("/admin/doctors/{$plain->id}/edit")
        ->assertInertia(fn (Assert $page) => $page->where('profile.type', 'medical')->where('has_bmdc_certificate', false));
});

it('lets an admin change the doctor type but not the doctor', function (): void {
    $admin = User::factory()->role(UserRole::Admin)->create();
    $user = User::factory()->role(UserRole::Doctor)->create();
    $doctor = Doctor::factory()->create(['user_id' => $user->id]);

    $this->actingAs($user)->put('/dashboard/profile', adminProfilePayload(['type' => 'dental']))->assertSessionHasNoErrors();
    expect($doctor->refresh()->type)->toBe(DoctorType::Medical);

    $this->actingAs($admin)->put("/admin/doctors/{$doctor->id}", adminProfilePayload(['type' => 'dental']))->assertSessionHasNoErrors();
    expect($doctor->refresh()->type)->toBe(DoctorType::Dental);

    $this->actingAs($admin)->put("/admin/doctors/{$doctor->id}", adminProfilePayload())->assertSessionHasNoErrors();
    expect($doctor->refresh()->type)->toBe(DoctorType::Dental);

    $this->actingAs($admin)->put("/admin/doctors/{$doctor->id}", adminProfilePayload(['type' => 'veterinary']))->assertSessionHasErrors('type');
});

it('treats doctors without a type as medical', function (): void {
    expect(Doctor::factory()->create()->refresh()->type)->toBe(DoctorType::Medical);

    $row = collect(Doctor::factory()->make()->getAttributes())->except('type')->all();
    $id = DB::table('doctors')->insertGetId($row);

    expect(Doctor::query()->findOrFail($id)->type)->toBe(DoctorType::Medical);
});

it('registers from an app, which is told that the code and the approval are still to come', function (): void {
    $token = $this->postJson('/api/v1/doctor/register', registrationPayload(['device_name' => 'Docora app']))->assertCreated()->json('data.token');

    $this->withToken($token)->getJson('/api/v1/auth/me')->assertOk()
        ->assertJsonPath('data.contacts_verified', false)
        ->assertJsonPath('data.doctor.status', 'pending');
});

it('shows the registration in bangla to a bangla reader', function (): void {
    $this->withUnencryptedCookie('locale', 'bn')->get('/register')->assertOk()
        ->assertSee('আপনার ডাক্তার অ্যাকাউন্ট তৈরি করুন')
        ->assertDontSee('Full name')
        ->assertDontSee('register_form.');

    $this->withHeader('Accept-Language', 'bn')->postJson('/api/v1/doctor/register', [])->assertUnprocessable()
        ->assertJsonPath('errors.registration_number.0', 'বিএমডিসি নম্বর দিতে হবে।');
});
