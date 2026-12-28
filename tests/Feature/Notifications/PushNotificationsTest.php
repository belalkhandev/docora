<?php

use App\Modules\Appointments\Enums\AppointmentStatus;
use App\Modules\Appointments\Models\Appointment;
use App\Modules\Auth\Models\DeviceToken;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Chambers\Database\Factories\ChamberFactory;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Notifications\Enums\PushKind;
use App\Modules\Notifications\Jobs\SendPush;
use App\Modules\Portal\Models\PatientSession;
use App\Modules\Portal\Services\PatientSessions;
use App\Modules\Sms\Models\SmsLog;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

const PUSH_PATIENT = '01712345678';

beforeEach(function (): void {
    $this->seed(CatalogSeeder::class);
    config(['docora.push.project' => 'docora-test']);
    Http::preventStrayRequests();
    Http::fake([
        'metadata.google.internal/*' => Http::response(['access_token' => 'server-token', 'expires_in' => 3600]),
        'fcm.googleapis.com/*' => fn () => $this->fcm ?? Http::response(['name' => 'projects/docora-test/messages/1']),
    ]);
    $this->doctorUser = User::factory()->create();
    $this->doctor = Doctor::factory()->create(['user_id' => $this->doctorUser->id]);
    $this->chamber = Chamber::factory()->create(['doctor_id' => $this->doctor->id, 'schedule' => ChamberFactory::schedule([], '00:00', '23:59'), 'auto_confirm' => true]);
});

function doctorPhone(User $user, string $token = 'doctor-phone'): string
{
    $signIn = $user->createToken('Docora app')->plainTextToken;
    test()->withToken($signIn)->postJson('/api/v1/me/devices', ['token' => $token, 'platform' => 'android'])->assertCreated();
    app('auth')->forgetGuards();

    return $signIn;
}

function patientPhone(string $token = 'patient-phone', string $phone = PUSH_PATIENT): string
{
    $signIn = app(PatientSessions::class)->start($phone, 'Docora app');
    test()->withToken($signIn)->postJson('/api/v1/patient/devices', ['token' => $token, 'platform' => 'android'])->assertCreated();

    return $signIn;
}

/** @return list<array<string, mixed>> what Firebase was asked to deliver */
function pushes(): array
{
    return Http::recorded(fn (Request $request): bool => str_contains($request->url(), 'fcm.googleapis.com'))
        ->map(fn (array $pair): array => $pair[0]['message'])->values()->all();
}

function pushBooking(Chamber $chamber, array $overrides = []): array
{
    return [
        'chamber_id' => $chamber->id, 'date' => now()->addDays(2)->toDateString(), 'patient_name' => 'Karim Uddin',
        'patient_phone' => PUSH_PATIENT, 'patient_gender' => 'male', 'patient_age' => 40, ...$overrides,
    ];
}

function pushAppointment(Chamber $chamber, array $overrides = []): Appointment
{
    return Appointment::factory()->create([
        'doctor_id' => $chamber->doctor_id, 'chamber_id' => $chamber->id, 'date' => now()->addDay()->toDateString(),
        'status' => 'confirmed', 'serial' => 1, 'patient_phone' => PUSH_PATIENT, 'patient_name' => 'Karim Uddin', ...$overrides,
    ]);
}

it('tells the doctor about a booking, without a word about the patient', function (): void {
    doctorPhone($this->doctorUser);
    doctorPhone(User::factory()->create(), 'someone-else');

    $id = $this->postJson('/api/v1/appointments', pushBooking($this->chamber))->assertCreated()->json('data.id') ?? Appointment::query()->sole()->id;

    expect(pushes())->toHaveCount(1)
        ->and(pushes()[0]['token'])->toBe('doctor-phone')
        ->and(pushes()[0]['data'])->toBe(['kind' => 'new_appointment', 'id' => (string) $id])
        ->and(json_encode(pushes()))->not->toContain('Karim', PUSH_PATIENT);
    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://fcm.googleapis.com/v1/projects/docora-test/messages:send'
        && $request->hasHeader('Authorization', 'Bearer server-token'));
});

it('does not tell the patient about a visit they are booking in the app', function (): void {
    $signIn = patientPhone();
    $this->withToken($signIn)->postJson('/api/v1/patient/appointments', pushBooking($this->chamber))->assertCreated();

    expect(pushes())->toBe([]);
});

it('tells the patient when the doctor confirms, moves or cancels the visit', function (): void {
    patientPhone();
    patientPhone('another-patient', '01898765432');
    $appointment = pushAppointment($this->chamber, ['status' => 'pending', 'serial' => null]);
    $status = fn (AppointmentStatus $status) => $this->actingAs($this->doctorUser)->patchJson("/api/v1/doctor/appointments/{$appointment->id}/status", ['status' => $status->value])->assertOk();

    $status(AppointmentStatus::Confirmed);
    $this->putJson("/api/v1/doctor/appointments/{$appointment->id}", pushBooking($this->chamber, ['date' => now()->addDays(3)->toDateString()]))->assertOk();
    $status(AppointmentStatus::Cancelled);

    expect(array_column(array_column(pushes(), 'data'), 'kind'))->toBe(['confirmed', 'rescheduled', 'cancelled'])
        ->and(array_unique(array_column(pushes(), 'token')))->toBe(['patient-phone']);
});

it('reminds patients also when the doctor sends no reminder SMS, once', function (): void {
    patientPhone();
    pushAppointment($this->chamber);

    $this->artisan('appointments:reminders day_before')->assertSuccessful();
    $this->artisan('appointments:reminders day_before')->assertSuccessful();

    expect(array_column(array_column(pushes(), 'data'), 'kind'))->toBe(['reminder'])
        ->and(SmsLog::query()->count())->toBe(0);
});

it('forgets the phone when the sign-in ends', function (): void {
    $doctor = doctorPhone($this->doctorUser);
    $patient = patientPhone();

    $this->withToken($doctor)->postJson('/api/v1/auth/logout')->assertNoContent();
    expect(DeviceToken::query()->pluck('token')->all())->toBe(['patient-phone']);

    $this->withToken($patient)->postJson('/api/v1/patient/logout')->assertNoContent();
    expect(DeviceToken::query()->count())->toBe(0);
});

it('moves a phone to whoever signs in on it next', function (): void {
    doctorPhone($this->doctorUser, 'shared-phone');
    $this->withToken(app(PatientSessions::class)->start(PUSH_PATIENT, null))->postJson('/api/v1/patient/devices', ['token' => 'shared-phone', 'platform' => 'android'])->assertOk();

    $device = DeviceToken::query()->sole();
    expect($device->user_id)->toBeNull()->and($device->personal_access_token_id)->toBeNull()
        ->and($device->patient_session_id)->toBe(PatientSession::query()->sole()->id);
});

it('lets a patient switch it off for their own phone only', function (): void {
    patientPhone();
    $other = app(PatientSessions::class)->start('01898765432', null);

    $this->withToken($other)->deleteJson('/api/v1/patient/devices', ['token' => 'patient-phone'])->assertNoContent();
    expect(DeviceToken::query()->count())->toBe(1);
    $this->withToken('patient_wrong')->postJson('/api/v1/patient/devices', ['token' => 'x', 'platform' => 'android'])->assertUnauthorized();
});

it('forgets a phone that removed the app, and tries again after any other refusal', function (): void {
    patientPhone();
    $device = DeviceToken::query()->sole();

    $this->fcm = Http::response(['error' => ['code' => 503]], 503);
    expect(fn () => SendPush::dispatchSync($device->id, PushKind::Reminder, 1))->toThrow(Exception::class)
        ->and(DeviceToken::query()->count())->toBe(1);

    $this->fcm = Http::response(['error' => ['code' => 404, 'details' => [['errorCode' => 'UNREGISTERED']]]], 404);
    SendPush::dispatchSync($device->id, PushKind::Reminder, 1);
    expect(DeviceToken::query()->count())->toBe(0);
});

it('sends nothing without a Firebase project', function (): void {
    config(['docora.push.project' => null]);
    doctorPhone($this->doctorUser);
    $this->postJson('/api/v1/appointments', pushBooking($this->chamber))->assertCreated();

    expect(pushes())->toBe([]);
});
