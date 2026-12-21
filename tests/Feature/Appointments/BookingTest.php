<?php

declare(strict_types=1);

use App\Modules\Appointments\Enums\AppointmentStatus;
use App\Modules\Appointments\Models\Appointment;
use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Chambers\Database\Factories\ChamberFactory;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Sms\Models\SmsLog;
use App\Modules\Sms\Models\SmsWallet;
use Carbon\CarbonImmutable;

function openChamber(array $attributes = [], array $doctor = []): Chamber
{
    $doctorModel = Doctor::factory()->create($doctor);

    return Chamber::factory()->create([
        'doctor_id' => $doctorModel->id,
        'schedule' => ChamberFactory::schedule([], '00:00', '23:59'),
        ...$attributes,
    ]);
}

function bookingPayload(Chamber $chamber, array $overrides = []): array
{
    return [
        'chamber_id' => $chamber->id,
        'date' => CarbonImmutable::now()->addDay()->toDateString(),
        'patient_name' => 'Karim Uddin',
        'patient_phone' => '+880 1712-345678',
        'patient_gender' => 'male',
        'patient_age' => 40,
        ...$overrides,
    ];
}

beforeEach(function (): void {
    $this->seed(CatalogSeeder::class);
});

it('always books an online visit as new, whatever the request says', function (): void {
    $chamber = openChamber();
    $this->postJson('/api/v1/appointments', bookingPayload($chamber, ['visit_type' => 'report']))->assertCreated();

    expect(Appointment::query()->sole()->visit_type->value)->toBe('new');
});

it('lists bookable dates with capacity', function (): void {
    $chamber = openChamber(['daily_limit' => 2]);
    $tomorrow = CarbonImmutable::now()->addDay()->toDateString();

    Appointment::factory()->count(2)->create(['chamber_id' => $chamber->id, 'date' => $tomorrow]);

    $dates = collect($this->getJson("/api/v1/chambers/{$chamber->id}/availability")->assertOk()->json('data'));

    expect($dates)->not->toBeEmpty()
        ->and($dates->firstWhere('date', $tomorrow))->toMatchArray(['taken' => 2, 'limit' => 2, 'full' => true]);
});

it('books a pending appointment, normalizes the phone and queues an sms', function (): void {
    $chamber = openChamber();
    SmsWallet::query()->create(['doctor_id' => $chamber->doctor_id, 'balance' => 50]);

    $this->postJson('/api/v1/appointments', bookingPayload($chamber))
        ->assertCreated()
        ->assertJsonPath('data.status', 'pending')
        ->assertJsonPath('data.patient_phone', '01712345678')
        ->assertJsonPath('data.serial', null);

    expect(SmsLog::query()->where('kind', 'received')->where('status', 'sent')->count())->toBe(1);
});

it('auto confirms and issues sequential serials with expected times', function (): void {
    $chamber = openChamber(['auto_confirm' => true, 'slot_minutes' => 15, 'schedule' => ChamberFactory::schedule([], '17:00', '21:00')]);

    $first = $this->postJson('/api/v1/appointments', bookingPayload($chamber, ['patient_phone' => '01711111111']))->assertCreated();
    $second = $this->postJson('/api/v1/appointments', bookingPayload($chamber, ['patient_phone' => '01722222222']))->assertCreated();

    expect($first->json('data.serial'))->toBe(1)
        ->and($first->json('data.expected_time'))->toBe('17:00')
        ->and($second->json('data.serial'))->toBe(2)
        ->and($second->json('data.expected_time'))->toBe('17:15')
        ->and($second->json('data.status'))->toBe('confirmed');
});

it('rejects duplicates, full days, unbookable dates and unpublished doctors', function (): void {
    $chamber = openChamber(['daily_limit' => 1]);

    $this->postJson('/api/v1/appointments', bookingPayload($chamber))->assertCreated();
    $this->postJson('/api/v1/appointments', bookingPayload($chamber))->assertUnprocessable()->assertJsonValidationErrors('patient_phone');
    $this->postJson('/api/v1/appointments', bookingPayload($chamber, ['patient_phone' => '01733333333']))->assertUnprocessable()->assertJsonValidationErrors('date');
    $this->postJson('/api/v1/appointments', bookingPayload($chamber, ['date' => CarbonImmutable::now()->addDays(40)->toDateString()]))->assertUnprocessable();

    $hidden = openChamber([], ['status' => 'draft']);
    $this->postJson('/api/v1/appointments', bookingPayload($hidden))->assertNotFound();
});

it('blocks closed weekdays', function (): void {
    $tomorrow = CarbonImmutable::now()->addDay();
    $chamber = openChamber(['schedule' => ChamberFactory::schedule([strtolower($tomorrow->englishDayOfWeek)], '00:00', '23:59')]);

    $this->postJson('/api/v1/appointments', bookingPayload($chamber, ['date' => $tomorrow->toDateString()]))
        ->assertUnprocessable()->assertJsonValidationErrors('date');
});

it('lets patients list and cancel their own appointments', function (): void {
    $patient = User::factory()->role(UserRole::Patient)->create();
    $chamber = openChamber();

    $reference = $this->actingAs($patient, 'sanctum')
        ->postJson('/api/v1/appointments', bookingPayload($chamber))->assertCreated()->json('data.reference');

    $this->actingAs($patient, 'sanctum')->getJson('/api/v1/me/appointments')->assertOk()->assertJsonPath('meta.total', 1);

    $this->actingAs($patient, 'sanctum')->postJson("/api/v1/me/appointments/{$reference}/cancel")
        ->assertOk()->assertJsonPath('data.status', 'cancelled');

    $this->actingAs($patient, 'sanctum')->postJson("/api/v1/me/appointments/{$reference}/cancel")->assertUnprocessable();

    $other = User::factory()->role(UserRole::Patient)->create();
    $this->actingAs($other, 'sanctum')->postJson("/api/v1/me/appointments/{$reference}/cancel")->assertNotFound();
});

it('renders the booking page with chambers and availability', function (): void {
    $chamber = openChamber([], ['slug' => 'dr-web']);

    $this->withUnencryptedCookie('locale', 'en')->get('/doctors/dr-web/book')
        ->assertOk()
        ->assertSee('noindex', false)
        ->assertSee($chamber->name)
        ->assertSee('Pick a date');
});

it('gives doctors a scoped appointment api with stats and status transitions', function (): void {
    $user = User::factory()->create();
    $doctor = Doctor::factory()->create(['user_id' => $user->id]);
    $chamber = Chamber::factory()->create(['doctor_id' => $doctor->id, 'schedule' => ChamberFactory::schedule([], '17:00', '21:00')]);
    $foreign = openChamber();
    $today = CarbonImmutable::now()->toDateString();

    $pending = Appointment::factory()->create(['chamber_id' => $chamber->id, 'date' => $today]);
    Appointment::factory()->create(['chamber_id' => $foreign->id, 'date' => $today]);

    $this->actingAs($user, 'sanctum');

    $this->getJson('/api/v1/doctor/appointments')->assertOk()->assertJsonPath('meta.total', 1);
    $this->getJson('/api/v1/doctor/appointments/stats')->assertOk()->assertJsonPath('data.today', 1)->assertJsonPath('data.pending', 1);

    $this->patchJson("/api/v1/doctor/appointments/{$pending->id}/status", ['status' => 'confirmed'])
        ->assertOk()->assertJsonPath('data.serial', 1)->assertJsonPath('data.expected_time', '17:00');

    $this->patchJson("/api/v1/doctor/appointments/{$pending->id}/status", ['status' => 'pending'])
        ->assertOk()->assertJsonPath('data.serial', null);

    $this->patchJson('/api/v1/doctor/appointments/'.Appointment::query()->where('chamber_id', $foreign->id)->value('id').'/status', ['status' => 'confirmed'])
        ->assertNotFound();

    $this->postJson('/api/v1/doctor/appointments', bookingPayload($foreign, ['status' => 'confirmed']))->assertNotFound();
    $this->postJson('/api/v1/doctor/appointments', bookingPayload($chamber, ['status' => 'confirmed', 'patient_phone' => '01755555555']))
        ->assertCreated()->assertJsonPath('data.status', 'confirmed');

    expect(Appointment::query()->where('status', AppointmentStatus::Confirmed)->count())->toBe(1);
});

it('keeps patients out of the doctor api', function (): void {
    $this->actingAs(User::factory()->role(UserRole::Patient)->create(), 'sanctum')
        ->getJson('/api/v1/doctor/appointments')->assertForbidden();
});
