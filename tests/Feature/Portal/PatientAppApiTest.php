<?php

use App\Modules\Appointments\Enums\AppointmentStatus;
use App\Modules\Appointments\Models\Appointment;
use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Organizations\Enums\LabOrderStatus;
use App\Modules\Organizations\Models\LabOrder;
use App\Modules\Organizations\Models\LabTest;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\PatientBill;
use App\Modules\Portal\Models\PatientSession;
use App\Modules\Portal\Services\PatientSessions;
use App\Modules\Prescriptions\Models\Prescription;
use App\Modules\Prescriptions\Support\RxDefaults;
use App\Modules\Sms\Models\SmsLog;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

beforeEach(function (): void {
    $this->seed(CatalogSeeder::class);
    $this->doctor = Doctor::factory()->create(['user_id' => User::factory()->create()->id]);
    $this->chamber = Chamber::factory()->create(['doctor_id' => $this->doctor->id, 'fee' => 800]);
});

/** Signs the app in as this number and sends the token with every later request of the test. */
function patientApp($test, string $phone = '01711223344'): string
{
    $token = app(PatientSessions::class)->start($phone, 'Test phone');
    $test->withToken($token);

    return $token;
}

function patientBill(User $owner, string $phone, array $values = []): PatientBill
{
    $organization = Organization::factory()->withOwner($owner)->create(['type' => 'hospital', 'name' => 'Alpha Hospital']);
    $test = LabTest::query()->create(['organization_id' => $organization->id, 'name' => 'CBC', 'price' => 400]);
    test()->actingAs($owner)->postJson('/org/bills', [
        'request_key' => (string) Str::uuid(), 'patient_name' => 'Rahela Khatun', 'patient_phone' => $phone,
        'items' => [['kind' => 'lab', 'lab_test_id' => $test->id, 'name' => 'CBC', 'quantity' => 1, 'unit_price' => 400]], ...$values,
    ])->assertCreated();
    app('auth')->forgetGuards();

    return PatientBill::query()->latest('id')->firstOrFail();
}

it('signs in anybody with a mobile number and the code sent to it', function (): void {
    $this->freezeSecond();
    $this->postJson('/api/v1/patient/code', ['phone' => '+880 1711-223344'])->assertOk()
        ->assertJsonPath('data.phone', '01711223344')->assertJsonPath('data.resend_in', 60);
    expect(SmsLog::query()->count())->toBe(1);

    // Asking again at once costs no second message.
    $this->postJson('/api/v1/patient/code', ['phone' => '01711223344'])->assertOk();
    expect(SmsLog::query()->count())->toBe(1);

    $this->postJson('/api/v1/patient/login', ['phone' => '01711223344', 'code' => '000000'])->assertJsonValidationErrorFor('code');
    $token = $this->postJson('/api/v1/patient/login', ['phone' => '01711223344', 'code' => '123456', 'device_name' => 'Docora app'])->assertCreated()->json('data.token');

    $this->withToken($token)->getJson('/api/v1/patient/me')->assertOk()->assertJsonPath('data.phone', '01711223344')->assertJsonPath('data.people', []);
    $this->getJson('/api/v1/patient/home')->assertOk()->assertJsonPath('data.next_appointment', null);

    $this->postJson('/api/v1/patient/logout')->assertNoContent();
    $this->getJson('/api/v1/patient/me')->assertUnauthorized();
});

it('refuses a number that cannot get a code', function (): void {
    $this->postJson('/api/v1/patient/code', ['phone' => '12345'])->assertJsonValidationErrorFor('phone');
    expect(SmsLog::query()->count())->toBe(0);
});

it('lets app store reviewers in with a fixed code on one number, without an SMS', function (): void {
    $login = fn (string $phone, string $code) => $this->postJson('/api/v1/patient/login', ['phone' => $phone, 'code' => $code]);
    $login('01700000001', '482913')->assertUnprocessable();

    config(['docora.otp.review_phone' => '01700000001', 'docora.otp.review_code' => '482913']);
    $this->postJson('/api/v1/patient/code', ['phone' => '01700000001'])->assertOk();
    expect(SmsLog::query()->count())->toBe(0);
    $login('01711223344', '482913')->assertUnprocessable();
    $login('01700000001', '482913')->assertCreated();

    config(['docora.otp.review_code' => '12']);
    $login('01700000001', '12')->assertUnprocessable();
});

it('stops guessing of the reviewers\' code', function (): void {
    config(['docora.otp.review_phone' => '01700000001', 'docora.otp.review_code' => '482913']);
    $login = fn (string $code) => $this->postJson('/api/v1/patient/login', ['phone' => '01700000001', 'code' => $code]);

    foreach (range(1, 10) as $guess) {
        $login('111111')->assertUnprocessable();
    }
    $login('482913')->assertUnprocessable();

    $this->travel(61)->minutes();
    $login('482913')->assertCreated();
});

it('ends a sign-in that was not used for three months, and keeps one that is used', function (): void {
    patientApp($this);

    $this->travel(80)->days();
    $this->getJson('/api/v1/patient/me')->assertOk();
    $this->travel(80)->days();
    $this->getJson('/api/v1/patient/me')->assertOk();
    $this->travel(91)->days();
    $this->getJson('/api/v1/patient/me')->assertUnauthorized();
});

it('keeps patient sign-ins and staff sign-ins apart', function (): void {
    $staff = User::factory()->role(UserRole::Doctor)->create()->createToken('app')->plainTextToken;

    foreach (['me', 'home', 'appointments', 'prescriptions', 'reports', 'bills', 'doctors', 'specialties'] as $path) {
        $this->getJson("/api/v1/patient/{$path}")->assertUnauthorized();
        $this->withToken($staff)->getJson("/api/v1/patient/{$path}")->assertUnauthorized();
        $this->flushHeaders();
    }

    app('auth')->forgetGuards();
    patientApp($this);
    foreach (['auth/me', 'me/appointments', 'doctor/appointments', 'doctor/rx/patients', 'org/today'] as $path) {
        $this->getJson("/api/v1/{$path}")->assertUnauthorized();
    }
});

it('books with the number of the sign-in, whatever number the app sends, and without a second code', function (): void {
    config(['docora.booking.otp_required' => true, 'docora.booking.daily_per_phone' => 1, 'docora.booking.daily_per_ip' => 0]);
    patientApp($this);
    $date = $this->getJson("/api/v1/patient/chambers/{$this->chamber->id}/availability")->assertOk()->json('data.0.date');
    $visit = ['chamber_id' => $this->chamber->id, 'date' => $date, 'patient_name' => 'Rahela Khatun', 'patient_phone' => '01955555555', 'patient_gender' => 'female', 'patient_age' => 40];

    $this->postJson('/api/v1/patient/appointments', [...$visit, 'patient_name' => ''])->assertJsonValidationErrorFor('patient_name');
    $id = $this->postJson('/api/v1/patient/appointments', $visit)->assertCreated()->json('data.id');

    expect(Appointment::query()->findOrFail($id))->patient_phone->toBe('01711223344')->source->toBe('app');
    $this->getJson('/api/v1/patient/appointments')->assertOk()->assertJsonPath('data.upcoming.0.id', $id);
    $this->getJson('/api/v1/patient/home')->assertJsonPath('data.next_appointment.doctor', $this->doctor->fullName());

    $this->postJson('/api/v1/patient/appointments', $visit)->assertJsonValidationErrorFor('patient_phone');
});

it('shows the live serial of the patient\'s own visit only', function (): void {
    $visit = fn (int $serial, array $values = []): Appointment => Appointment::factory()->status(AppointmentStatus::Confirmed, $serial)
        ->create(['doctor_id' => $this->doctor->id, 'chamber_id' => $this->chamber->id, 'date' => today(), ...$values]);
    $visit(1, ['called_at' => now()]);
    $visit(2);
    $mine = $visit(3, ['patient_phone' => '+8801711223344', 'patient_name' => 'Rahela Khatun']);
    $old = $visit(1, ['patient_phone' => '01711223344', 'date' => today()->subDay()]);
    $theirs = $visit(4, ['patient_phone' => '01955555555']);
    patientApp($this);

    $this->getJson("/api/v1/patient/appointments/{$mine->id}/serial")->assertOk()
        ->assertJsonPath('data.serial', 3)->assertJsonPath('data.ahead', 1)->assertJsonPath('data.queue.now', 1)
        ->assertJsonPath('data.called', false)->assertJsonPath('data.patient', 'Rahela Khatun');
    $this->getJson("/api/v1/patient/appointments/{$old->id}/serial")->assertNotFound();
    $this->getJson("/api/v1/patient/appointments/{$theirs->id}/serial")->assertNotFound();
});

it('shows the finished prescriptions of the whole family and nobody else', function (): void {
    $rx = fn (int $patientId, string $status = 'finalized'): Prescription => Prescription::query()->create([
        'doctor_id' => $this->doctor->id, 'patient_id' => $patientId, 'status' => $status, 'number' => $status === 'finalized' ? 'RX-'.random_int(100000, 999999) : null,
        'revision' => 1, 'lock_version' => 1, 'date' => today(), 'finalized_at' => $status === 'finalized' ? now() : null, 'content' => RxDefaults::content(),
    ]);
    $mother = sharedPatient($this->doctor, ['name' => 'Rahela Khatun', 'phone' => '01711223344']);
    $son = sharedPatient($this->doctor, ['name' => 'Rafi Khatun', 'phone' => '01711223344', 'gender' => 'male', 'date_of_birth' => today()->subYears(6)]);
    $mine = $rx($mother->id);
    $draft = $rx($mother->id, 'draft');
    $sons = $rx($son->id);
    $theirs = $rx(sharedPatient($this->doctor, ['name' => 'Stranger', 'phone' => '01955555555'])->id);
    patientApp($this);

    $this->getJson('/api/v1/patient/me')->assertJsonPath('data.people.*.name', ['Rahela Khatun', 'Rafi Khatun'])
        ->assertJsonPath('data.people.1.gender', 'male')->assertJsonPath('data.people.1.age', '6y');
    expect($this->getJson('/api/v1/patient/prescriptions')->assertOk()->json('data.*.id'))->toEqualCanonicalizing([$mine->id, $sons->id]);
    $this->getJson("/api/v1/patient/home?person={$son->id}")->assertJsonPath('data.last.id', $sons->id)->assertJsonPath('data.alerts.0.prescription_id', $sons->id);
    $this->getJson("/api/v1/patient/prescriptions/{$mine->id}")->assertOk()
        ->assertJsonPath('data.document.number', $mine->number)->assertJsonPath('data.doctor.name', $this->doctor->fullName());
    $this->getJson("/api/v1/patient/prescriptions/{$draft->id}")->assertNotFound();
    $this->getJson("/api/v1/patient/prescriptions/{$theirs->id}")->assertNotFound();
});

it('shows bills with the clinic\'s letterhead but not what staff wrote for each other', function (): void {
    $owner = User::factory()->role(UserRole::Organization)->create();
    $mine = patientBill($owner, '+8801711223344', ['discount' => 50, 'discount_reason' => 'Knows the owner']);
    $theirs = patientBill(User::factory()->role(UserRole::Organization)->create(), '01955555555');
    patientApp($this);

    $this->getJson('/api/v1/patient/bills')->assertOk()->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $mine->id)->assertJsonPath('data.0.place', 'Alpha Hospital');
    $answer = $this->getJson("/api/v1/patient/bills/{$mine->id}")->assertOk()
        ->assertJsonPath('data.bill.total', 350)->assertJsonPath('data.bill.items.0.name', 'CBC')->assertJsonPath('data.letterhead.name', 'Alpha Hospital');
    expect($answer->content())->not->toContain('Knows the owner');
    $this->getJson("/api/v1/patient/bills/{$theirs->id}")->assertNotFound();
});

it('opens a finished lab report for its own patient only', function (): void {
    Storage::fake('local')->put('lab/1/report.pdf', '%PDF-1.4');
    $order = fn (string $phone): LabOrder => tap(
        LabOrder::query()->where('patient_bill_id', patientBill(User::factory()->role(UserRole::Organization)->create(), $phone)->id)->firstOrFail(),
        fn (LabOrder $order) => $order->update(['status' => LabOrderStatus::Ready, 'ready_at' => now(), 'report_path' => 'lab/1/report.pdf']),
    );
    $mine = $order('01711223344');
    $theirs = $order('01955555555');
    patientApp($this);

    $this->getJson('/api/v1/patient/reports')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'CBC');
    $this->get("/api/v1/patient/reports/{$mine->id}")->assertOk();
    $this->get("/api/v1/patient/reports/{$theirs->id}")->assertNotFound();
});

it('cancels an own visit without an SMS', function (string $status): void {
    $visit = Appointment::factory()->create(['doctor_id' => $this->doctor->id, 'chamber_id' => $this->chamber->id, 'patient_phone' => '01711223344', 'date' => today(), 'status' => $status]);
    patientApp($this);

    $this->getJson("/api/v1/patient/appointments/{$visit->id}/serial")->assertJsonPath('data.can_cancel', true);
    $this->postJson("/api/v1/patient/appointments/{$visit->id}/cancel")->assertOk()
        ->assertJsonPath('data.status', 'cancelled')->assertJsonPath('data.can_cancel', false);

    expect($visit->refresh()->status)->toBe(AppointmentStatus::Cancelled)->and(SmsLog::query()->count())->toBe(0);
    $this->getJson('/api/v1/patient/appointments')->assertJsonCount(0, 'data.upcoming')->assertJsonCount(1, 'data.history');
})->with(['pending', 'confirmed']);

it('leaves a visit alone that the patient may not cancel', function (array $values, int $answer): void {
    $visit = Appointment::factory()->create(['doctor_id' => $this->doctor->id, 'chamber_id' => $this->chamber->id, 'patient_phone' => '01711223344', 'date' => today(), 'status' => 'confirmed', ...$values]);
    patientApp($this);

    $this->postJson("/api/v1/patient/appointments/{$visit->id}/cancel")->assertStatus($answer);
    expect($visit->refresh()->status->value)->toBe($values['status'] ?? 'confirmed');
})->with([
    'somebody else\'s' => [['patient_phone' => '01955555555'], 404],
    'already called in' => [['called_at' => '2026-01-01 10:00:00'], 422],
    'already done' => [['status' => 'completed'], 422],
    'in the past' => [['date' => '2020-01-01'], 422],
]);

it('leaves a visit to the clinic once there is a bill for it', function (): void {
    $visit = Appointment::factory()->create(['doctor_id' => $this->doctor->id, 'chamber_id' => $this->chamber->id, 'patient_phone' => '01711223344', 'date' => today(), 'status' => 'confirmed']);
    $bill = patientBill(User::factory()->role(UserRole::Organization)->create(), '01711223344');
    $bill->update(['appointment_id' => $visit->id]);
    patientApp($this);

    $this->getJson("/api/v1/patient/appointments/{$visit->id}/serial")->assertJsonPath('data.can_cancel', false);
    $this->postJson("/api/v1/patient/appointments/{$visit->id}/cancel")->assertUnprocessable();

    $bill->update(['cancelled_at' => now()]);
    $this->postJson("/api/v1/patient/appointments/{$visit->id}/cancel")->assertOk();
});

it('deletes the account: signs out every phone, cancels coming visits and hides old records, which the doctor keeps', function (): void {
    $visit = fn (array $values): Appointment => Appointment::factory()->create(['doctor_id' => $this->doctor->id, 'chamber_id' => $this->chamber->id, 'patient_phone' => '01711223344', 'date' => today(), 'status' => 'confirmed', ...$values]);
    $rx = fn (int $patientId): Prescription => Prescription::query()->create([
        'doctor_id' => $this->doctor->id, 'patient_id' => $patientId, 'status' => 'finalized', 'number' => 'RX-'.random_int(100000, 999999),
        'revision' => 1, 'lock_version' => 1, 'date' => today(), 'finalized_at' => now(), 'content' => RxDefaults::content(),
    ]);
    $coming = $visit([]);
    $calledIn = $visit(['called_at' => now()]);
    $theirs = $visit(['patient_phone' => '01955555555']);
    $patient = sharedPatient($this->doctor, ['name' => 'Rahela Khatun', 'phone' => '01711223344']);
    $old = $rx($patient->id);
    $bill = patientBill(User::factory()->role(UserRole::Organization)->create(), '01711223344');
    $report = LabOrder::query()->where('patient_bill_id', $bill->id)->firstOrFail();
    $report->update(['status' => LabOrderStatus::Ready, 'ready_at' => now(), 'report_path' => 'lab/1/report.pdf']);
    $otherPhone = app(PatientSessions::class)->start('01711223344', 'Second phone');
    $stranger = app(PatientSessions::class)->start('01955555555', 'Stranger');
    patientApp($this);

    $this->deleteJson('/api/v1/patient/account')->assertNoContent();

    $this->getJson('/api/v1/patient/me')->assertUnauthorized();
    $this->withToken($otherPhone)->getJson('/api/v1/patient/me')->assertUnauthorized();
    $this->withToken($stranger)->getJson('/api/v1/patient/me')->assertOk();
    expect($coming->refresh()->status)->toBe(AppointmentStatus::Cancelled)
        ->and($calledIn->refresh()->status)->toBe(AppointmentStatus::Confirmed)
        ->and($theirs->refresh()->status)->toBe(AppointmentStatus::Confirmed)
        ->and($old->fresh())->not->toBeNull()
        ->and($patient->fresh()->phone)->toBe('01711223344');

    // The same number starts again with an empty account.
    $this->travel(1)->minutes();
    patientApp($this);
    $this->getJson('/api/v1/patient/me')->assertOk()->assertJsonPath('data.name', '')->assertJsonPath('data.people', []);
    $this->getJson('/api/v1/patient/appointments')->assertJsonCount(0, 'data.upcoming')->assertJsonCount(0, 'data.history');
    foreach (['prescriptions' => $old->id, 'reports' => $report->id, 'bills' => $bill->id] as $kind => $id) {
        $this->getJson("/api/v1/patient/{$kind}")->assertOk()->assertJsonCount(0, 'data');
        $this->getJson("/api/v1/patient/{$kind}/{$id}")->assertNotFound();
    }

    // A new visit to the same doctor shows, the old prescription still does not.
    $new = $rx($patient->id);
    $this->getJson('/api/v1/patient/me')->assertJsonPath('data.people.*.name', ['Rahela Khatun']);
    expect($this->getJson('/api/v1/patient/prescriptions')->json('data.*.id'))->toBe([$new->id]);
    $this->getJson("/api/v1/patient/prescriptions/{$old->id}")->assertNotFound();
});

it('needs a sign-in to delete an account', function (): void {
    $this->deleteJson('/api/v1/patient/account')->assertUnauthorized();
});

it('counts requests by sign-in, so patients behind one address do not block each other', function (): void {
    patientApp($this);
    foreach (range(1, 120) as $time) {
        $this->getJson('/api/v1/patient/me')->assertOk();
    }
    $this->getJson('/api/v1/patient/me')->assertTooManyRequests();

    patientApp($this, '01811223344');
    $this->getJson('/api/v1/patient/me')->assertOk();
    expect(PatientSession::query()->count())->toBe(2);
});
