<?php

use App\Modules\Appointments\Models\Appointment;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Doctors\Support\DoctorScope;
use App\Modules\Prescriptions\Models\Prescription;
use App\Modules\Prescriptions\Services\PrescriptionService;
use App\Modules\Prescriptions\Support\RxDefaults;
use App\Modules\Sms\Models\SmsLog;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(fn () => $this->seed([CatalogSeeder::class]));

function portalDoctor(): array
{
    $user = User::factory()->create();
    $doctor = Doctor::factory()->create(['user_id' => $user->id]);

    return [$user, $doctor, Chamber::factory()->create(['doctor_id' => $doctor->id])];
}

function portalRx(Doctor $doctor, int $patientId, string $status = 'finalized'): Prescription
{
    return Prescription::query()->create([
        'doctor_id' => $doctor->id, 'patient_id' => $patientId, 'status' => $status, 'number' => $status === 'finalized' ? 'RX-'.random_int(100000, 999999) : null,
        'revision' => 1, 'lock_version' => 1, 'date' => now()->toDateString(), 'finalized_at' => $status === 'finalized' ? now() : null,
        'content' => [...RxDefaults::content(), 'medicines' => [[
            'name' => 'Tab. Napa 500 mg', 'generic' => 'Paracetamol', 'note' => '', 'custom' => false,
            'steps' => [['frequency' => '1+1+1', 'instruction' => 'After meal', 'duration' => '5 days']],
        ]]],
    ]);
}

function portalLogin($test, string $phone): void
{
    $test->post('/patient/login', ['phone' => $phone])->assertRedirect('/patient/verify');
    $test->post('/patient/verify', ['code' => '123456'])->assertRedirect('/patient');
}

it('logs a patient in with a phone number and a code and shows the whole family', function (): void {
    [, $doctor] = portalDoctor();
    [, $other] = portalDoctor();
    $mother = sharedPatient($doctor, ['name' => 'Rahela Khatun', 'phone' => '01711223344', 'gender' => 'female']);
    $son = sharedPatient($other, ['name' => 'Rafi Khatun', 'phone' => '01711223344']);
    $stranger = sharedPatient($doctor, ['name' => 'Stranger', 'phone' => '01955555555']);

    portalRx($doctor, $mother->id);
    portalRx($other, $son->id);
    portalRx($doctor, $mother->id, 'draft');
    portalRx($doctor, $stranger->id);

    portalLogin($this, '+880 1711-223344');

    $this->get('/patient')->assertInertia(fn (Assert $page) => $page
        ->component('Portal/Home')
        ->has('people', 2)
        ->where('people.0.name', 'Rahela Khatun')
        ->where('people.0.is_child', false)
        ->where('account.name', 'Rahela Khatun')
        ->where('account.phone', '01711223344')
        ->where('people.1.name', 'Rafi Khatun')
        ->where('people.1.is_child', true)
        ->where('person', 'Rahela Khatun')
        ->where('last.medicines.0.name', 'Tab. Napa 500 mg')
        ->has('recent_prescriptions', 1)
        ->has('recent_appointments', 0));

    $this->get("/patient?person={$son->id}")->assertInertia(fn (Assert $page) => $page->where('person', 'Rafi Khatun')->has('last'));

    $this->get('/patient/prescriptions')->assertInertia(fn (Assert $page) => $page
        ->component('Portal/Prescriptions')
        ->has('prescriptions', 2));
});

it('shows no family tabs data when the phone has a single patient', function (): void {
    [, $doctor] = portalDoctor();
    sharedPatient($doctor, ['name' => 'Karim Uddin', 'phone' => '01811223344']);

    portalLogin($this, '01811223344');

    $this->get('/patient')->assertInertia(fn (Assert $page) => $page->has('people', 1)->where('last', null)->where('next_appointment', null));
});

it('lets in somebody who has only booked a visit, whatever way the number was written', function (): void {
    [, $doctor, $chamber] = portalDoctor();
    Appointment::factory()->create(['chamber_id' => $chamber->id, 'doctor_id' => $doctor->id, 'patient_name' => 'Karim Uddin', 'patient_phone' => '+8801811223344']);

    portalLogin($this, '01811223344');

    $this->get('/patient')->assertInertia(fn (Assert $page) => $page->has('people', 0)->where('account.name', 'Karim Uddin')->where('last', null));
    $props = $this->get('/patient/appointments')->viewData('page')['props'];
    expect([...$props['upcoming'], ...$props['history']])->toHaveCount(1);
    $this->get('/patient/prescriptions')->assertInertia(fn (Assert $page) => $page->has('prescriptions', 0));
    $this->get('/patient/reports')->assertOk();
});

it('rejects a wrong code, a wrong number and anonymous visitors', function (): void {
    [, $doctor] = portalDoctor();
    sharedPatient($doctor, ['name' => 'Karim', 'phone' => '01811223344']);

    $this->get('/patient')->assertRedirect('/patient/login');

    $this->post('/patient/login', ['phone' => '123'])->assertSessionHasErrors('phone');

    $this->post('/patient/login', ['phone' => '01811223344'])->assertRedirect('/patient/verify');
    $this->post('/patient/verify', ['code' => '000000'])->assertSessionHasErrors('code');
    $this->get('/patient')->assertRedirect('/patient/login');
});

it('lets in a new patient with no records and shows an empty account', function (): void {
    portalLogin($this, '01999999999');

    expect(SmsLog::query()->where('recipient', '01999999999')->count())->toBe(1);
    $this->get('/patient')->assertInertia(fn (Assert $page) => $page
        ->component('Portal/Home')
        ->has('people', 0)
        ->where('account.name', '')
        ->where('last', null)
        ->where('next_appointment', null));

    foreach (['prescriptions', 'appointments', 'reports'] as $page) {
        $this->get("/patient/{$page}")->assertOk();
    }
});

it('locks the code after too many wrong attempts', function (): void {
    [, $doctor] = portalDoctor();
    sharedPatient($doctor, ['name' => 'Karim', 'phone' => '01811223344']);

    $this->post('/patient/login', ['phone' => '01811223344']);

    foreach (range(1, 5) as $attempt) {
        $this->post('/patient/verify', ['code' => '00000'.$attempt])->assertSessionHasErrors('code');
    }

    $this->post('/patient/verify', ['code' => '123456'])->assertSessionHasErrors('code');
});

it('lists appointments by phone and opens only the family prescriptions', function (): void {
    [, $doctor, $chamber] = portalDoctor();
    $patient = sharedPatient($doctor, ['name' => 'Rahela Khatun', 'phone' => '01711223344']);
    $stranger = sharedPatient($doctor, ['name' => 'Stranger', 'phone' => '01955555555']);
    Appointment::factory()->create(['chamber_id' => $chamber->id, 'doctor_id' => $doctor->id, 'patient_name' => 'Rahela Khatun', 'patient_phone' => '01711223344']);
    Appointment::factory()->create(['chamber_id' => $chamber->id, 'doctor_id' => $doctor->id, 'patient_name' => 'Stranger', 'patient_phone' => '01955555555']);
    $mine = portalRx($doctor, $patient->id);
    $theirs = portalRx($doctor, $stranger->id);

    portalLogin($this, '01711223344');

    $props = $this->get('/patient/appointments')->assertInertia(fn (Assert $page) => $page->component('Portal/Appointments'))->viewData('page')['props'];

    expect(count($props['upcoming']) + count($props['history']))->toBe(1)
        ->and(collect([...$props['upcoming'], ...$props['history']])->pluck('patient')->all())->toBe(['Rahela Khatun']);

    $this->get("/patient/prescriptions/{$mine->id}")->assertInertia(fn (Assert $page) => $page
        ->component('Portal/Prescription')
        ->where('sheet.document.number', $mine->number)
        ->where('sheet.doctor.name', $doctor->fullName())
        ->has('sheet.settings.layout')
        ->has('sheet.settings.print')
        ->where('sheet.patient.notes', null)
        ->where('sheet.document.content.medicines.0.name', 'Tab. Napa 500 mg'));

    $this->get("/patient/prescriptions/{$theirs->id}")->assertNotFound();
});

it('lets a patient cancel their own visit, but not one they were already called in for', function (): void {
    [, $doctor, $chamber] = portalDoctor();
    $visit = fn (array $values = []): Appointment => Appointment::factory()->create(['chamber_id' => $chamber->id, 'doctor_id' => $doctor->id, 'patient_phone' => '01711223344', 'date' => today(), 'status' => 'confirmed', ...$values]);
    $mine = $visit();
    $called = $visit(['called_at' => now()]);
    $theirs = $visit(['patient_phone' => '01955555555']);
    $this->post("/patient/appointments/{$mine->id}/cancel")->assertRedirect('/patient/login');
    portalLogin($this, '01711223344');

    $upcoming = collect($this->get('/patient/appointments')->viewData('page')['props']['upcoming'])->pluck('can_cancel', 'id');
    expect($upcoming->all())->toEqual([$mine->id => true, $called->id => false]);

    $this->from('/patient/appointments')->post("/patient/appointments/{$mine->id}/cancel")->assertRedirect('/patient/appointments')->assertSessionHasNoErrors();
    $this->from('/patient/appointments')->post("/patient/appointments/{$called->id}/cancel")->assertSessionHasErrors('appointment');
    $this->post("/patient/appointments/{$theirs->id}/cancel")->assertNotFound();

    expect([$mine, $called, $theirs])->sequence(
        fn ($one) => $one->refresh()->status->value->toBe('cancelled'),
        fn ($one) => $one->refresh()->status->value->toBe('confirmed'),
        fn ($one) => $one->refresh()->status->value->toBe('confirmed'),
    );
});

it('sends no sms when a prescription is completed, and shows it in the patient portal', function (): void {
    [, $doctor] = portalDoctor();
    $patient = sharedPatient($doctor, ['name' => 'Rahela Khatun', 'phone' => '01711223344']);
    $draft = portalRx($doctor, $patient->id, 'draft');

    app(PrescriptionService::class)->finalize(new DoctorScope($doctor->id), $draft->id);

    expect(SmsLog::query()->exists())->toBeFalse();

    portalLogin($this, '01711223344');
    $this->get("/patient/prescriptions/{$draft->id}")->assertOk();
});

it('keeps the doctor login and the patient login apart', function (): void {
    [$user, $doctor] = portalDoctor();
    sharedPatient($doctor, ['name' => 'Karim Uddin', 'phone' => '01811223344']);

    $this->actingAs($user)->get('/patient')->assertRedirect('/patient/login');
    $this->get('/patient/login')->assertRedirect('/login?as=patient');

    portalLogin($this, '01811223344');
    $this->post('/patient/logout')->assertRedirect('/patient/login');

    $this->assertAuthenticatedAs($user);
});

it('shows a wrong code on the code page and lets the patient ask again or use another number', function (): void {
    [, $doctor] = portalDoctor();
    sharedPatient($doctor, ['name' => 'Karim', 'phone' => '01811223344']);

    $this->post('/patient/login', ['phone' => '01811223344']);
    $this->from('/patient/verify')->followingRedirects()->post('/patient/verify', ['code' => '000000'])->assertOk()
        ->assertSee('That code is not correct or has expired.')
        ->assertSee('action="'.route('portal.send').'"', false)
        ->assertSee('href="'.locale_route('login', ['as' => 'patient']).'"', false);
});

it('shows the code page in the language of the reader', function (string $locale, string $heading): void {
    $this->withUnencryptedCookie('locale', $locale)->withSession(['portal.pending' => '01811223344'])->get('/patient/verify')
        ->assertOk()->assertSee($heading)->assertSee('01811223344')->assertSee('noindex, nofollow', false)
        ->assertSee('<header', false)->assertSee('<footer', false);
})->with(['bangla' => ['bn', 'কোডটি লিখুন'], 'english' => ['en', 'Enter your code']]);
