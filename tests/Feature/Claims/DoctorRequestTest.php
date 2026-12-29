<?php

use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Claims\Enums\RequestKind;
use App\Modules\Claims\Enums\RequestStatus;
use App\Modules\Claims\Models\DoctorRequest;
use App\Modules\Claims\Services\ClaimSettings;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Media\Models\Media;
use App\Modules\Media\Services\MediaService;
use App\Modules\Sms\Models\SmsLog;
use App\Modules\Sms\Services\PhoneOtpService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

function claimPayload(array $overrides = []): array
{
    $phone = $overrides['phone'] ?? '01711223344';
    app(PhoneOtpService::class)->issue($phone, 'claim', 'claim');

    return [
        'name' => 'Imported Person',
        'phone' => $phone,
        'code' => '123456',
        'email' => 'imported@example.com',
        'registration_number' => 'A-77777',
        'certificate' => UploadedFile::fake()->create('bmdc.pdf', 200, 'application/pdf'),
        ...$overrides,
    ];
}

function sendClaim(array $overrides = []): DoctorRequest
{
    test()->post('/api/v1/doctors/dr-imported/claim', claimPayload($overrides), ['Accept' => 'application/json'])->assertCreated();

    return DoctorRequest::query()->latest('id')->firstOrFail();
}

function reviewRequest(DoctorRequest $request, string $action = 'approve', ?string $note = null)
{
    return test()->actingAs(User::factory()->role(UserRole::Admin)->create())->patch("/admin/claims/{$request->id}", ['action' => $action, 'note' => $note]);
}

beforeEach(function (): void {
    $this->seed(CatalogSeeder::class);
    Storage::fake('local');
    Storage::fake('public');
    $this->doctor = Doctor::factory()->unclaimed()->create(['slug' => 'dr-imported', 'first_name' => 'Imported', 'last_name' => 'Person', 'registration_number' => null]);
    Chamber::factory()->create(['doctor_id' => $this->doctor->id, 'fee' => null]);
});

it('hides the claim link, page and form until an admin switches claiming on', function (): void {
    $this->get('/doctors/dr-imported')->assertOk()->assertDontSee('/doctors/dr-imported/claim', false)->assertSee('/doctors/dr-imported/report', false);
    $this->get('/doctors/dr-imported/claim')->assertNotFound();
    $this->postJson('/api/v1/doctors/dr-imported/claim/code', ['phone' => '01711223344'])->assertNotFound();
    $this->post('/api/v1/doctors/dr-imported/claim', claimPayload(), ['Accept' => 'application/json'])->assertNotFound();

    $this->actingAs(User::factory()->role(UserRole::Admin)->create())->put('/admin/claims/settings', ['enabled' => true])->assertSessionHasNoErrors();

    $this->get('/doctors/dr-imported')->assertSee('/doctors/dr-imported/claim', false);
    $this->get('/doctors/dr-imported/claim')->assertOk()->assertSee('name="certificate"', false);
});

it('never offers a claim for a doctor with an account', function (): void {
    app(ClaimSettings::class)->update(true);
    Doctor::factory()->create(['slug' => 'dr-own']);

    $this->get('/doctors/dr-own')->assertDontSee('/doctors/dr-own/claim', false)->assertDontSee('/doctors/dr-own/report', false);
    $this->get('/doctors/dr-own/claim')->assertNotFound();
    $this->get('/doctors/dr-own/report')->assertNotFound();
});

it('gives the profile to the doctor once the admin approves, and booking stays off', function (): void {
    app(ClaimSettings::class)->update(true);
    $claim = sendClaim();
    Storage::disk('local')->assertExists($claim->certificate_path);
    expect($this->doctor->refresh()->isUnclaimed())->toBeTrue();

    app(ClaimSettings::class)->update(false);
    reviewRequest($claim)->assertSessionHasNoErrors();

    $doctor = $this->doctor->refresh();
    expect($doctor->isUnclaimed())->toBeFalse()
        ->and($doctor->user->phone)->toBe('01711223344')
        ->and($doctor->user->role)->toBe(UserRole::Doctor)
        ->and($doctor->user->phone_verified_at)->not->toBeNull()
        ->and($doctor->registration_number)->toBe('A-77777')
        ->and($doctor->bmdc_certificate_path)->toBe($claim->certificate_path)
        ->and($doctor->accepts_appointments)->toBeFalse()
        ->and($claim->refresh()->status)->toBe(RequestStatus::Approved)
        ->and(SmsLog::query()->where('recipient', '01711223344')->latest('id')->value('body'))->toContain('/start');

    reviewRequest($claim, 'reject');
    expect($claim->refresh()->status)->toBe(RequestStatus::Approved);
});

it('refuses a wrong code, a missing certificate, a known account and a second request', function (): void {
    app(ClaimSettings::class)->update(true);
    User::factory()->create(['phone' => '01799999999', 'email' => 'known@example.com']);
    $send = fn (array $overrides) => $this->post('/api/v1/doctors/dr-imported/claim', claimPayload($overrides), ['Accept' => 'application/json'])->assertUnprocessable();

    $send(['code' => '000000'])->assertJsonValidationErrors('code');
    $send(['certificate' => null])->assertJsonValidationErrors('certificate');
    $send(['certificate' => UploadedFile::fake()->create('page.html', 5, 'text/html')])->assertJsonValidationErrors('certificate');
    $send(['email' => 'known@example.com'])->assertJsonValidationErrors('email');
    $send(['phone' => '01799999999'])->assertJsonValidationErrors('phone');
    expect(DoctorRequest::query()->count())->toBe(0);

    sendClaim();
    $send([])->assertJsonValidationErrors('phone');
});

it('accepts only one of two claims on the same profile and deletes the refused certificate', function (): void {
    app(ClaimSettings::class)->update(true);
    $first = sendClaim();
    $second = sendClaim(['phone' => '01811223344', 'email' => 'second@example.com', 'registration_number' => 'A-88888']);

    reviewRequest($second)->assertSessionHasNoErrors();

    expect($first->refresh()->status)->toBe(RequestStatus::Rejected)
        ->and($first->certificate_path)->toBeNull()
        ->and($this->doctor->refresh()->registration_number)->toBe('A-88888')
        ->and(Storage::disk('local')->allFiles('doctor-requests'))->toBe([$second->certificate_path]);
});

it('does not approve a claim whose BMDC number or phone is taken by then', function (array $doctor, array $user): void {
    app(ClaimSettings::class)->update(true);
    $claim = sendClaim();
    Doctor::factory()->create($doctor);
    User::factory()->create($user);

    reviewRequest($claim)->assertSessionHasErrors();

    expect($claim->refresh()->status)->toBe(RequestStatus::Pending)->and($this->doctor->refresh()->isUnclaimed())->toBeTrue();
})->with([
    'BMDC' => [['registration_number' => 'A-77777'], []],
    'phone' => [[], ['phone' => '01711223344']],
]);

it('takes corrections and removal requests even while claiming is off', function (): void {
    $this->get('/doctors/dr-imported/report')->assertOk();
    $this->postJson('/api/v1/doctors/dr-imported/report', ['kind' => 'correction', 'name' => 'Rahim', 'phone' => '01711223344'])->assertJsonValidationErrors('message');
    $this->postJson('/api/v1/doctors/dr-imported/report', ['kind' => 'claim', 'name' => 'Rahim', 'phone' => '01711223344'])->assertJsonValidationErrors('kind');
    $this->postJson('/api/v1/doctors/dr-imported/report', ['kind' => 'correction', 'name' => 'Rahim', 'phone' => '01711223344', 'message' => 'Wrong phone'])->assertCreated();
    $this->postJson('/api/v1/doctors/dr-imported/report', ['kind' => 'correction', 'name' => 'Rahim', 'phone' => '01711223344', 'message' => 'Wrong fee'])->assertCreated();

    $report = DoctorRequest::query()->sole();
    expect($report->message)->toBe('Wrong fee');

    reviewRequest($report)->assertSessionHasNoErrors();
    expect($report->refresh()->status)->toBe(RequestStatus::Approved)->and($this->doctor->refresh()->isUnclaimed())->toBeTrue();
});

it('removes the profile with its photo when the admin accepts a removal request', function (): void {
    $photo = app(MediaService::class)->upload(UploadedFile::fake()->image('doctor.jpg', 60, 60), $this->doctor, 'photo', 'doctors');
    $this->postJson('/api/v1/doctors/dr-imported/report', ['kind' => 'removal', 'name' => 'Rahim', 'phone' => '01711223344'])->assertCreated();
    $request = DoctorRequest::query()->where('kind', RequestKind::Removal)->sole();

    reviewRequest($request)->assertSessionHasNoErrors();

    expect(Doctor::query()->whereKey($this->doctor->id)->exists())->toBeFalse()
        ->and(Media::query()->count())->toBe(0)
        ->and($request->refresh())->doctor_id->toBeNull()->status->toBe(RequestStatus::Approved);
    Storage::disk('public')->assertMissing($photo->path);
});

it('shows the requests and certificates only to admins', function (): void {
    app(ClaimSettings::class)->update(true);
    $claim = sendClaim();

    $this->actingAs(User::factory()->create())->get("/admin/claims/{$claim->id}/certificate")->assertForbidden();
    $this->actingAs(User::factory()->role(UserRole::Admin)->create())->get('/admin/claims?status=pending&kind=claim')->assertInertia(fn (Assert $page) => $page
        ->component('Admin/Claims/Index')->where('enabled', true)->has('requests.data', 1)->where('requests.data.0.has_certificate', true));
    $this->get("/admin/claims/{$claim->id}/certificate")->assertOk();
});
