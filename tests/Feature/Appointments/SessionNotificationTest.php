<?php

use App\Modules\Appointments\Mail\AppointmentMail;
use App\Modules\Appointments\Models\Appointment;
use App\Modules\Auth\Mail\VerificationCodeMail;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Chambers\Database\Factories\ChamberFactory;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Prescriptions\Mail\FollowUpReminderMail;
use App\Modules\Prescriptions\Models\Prescription;
use App\Modules\Prescriptions\Support\FollowUpDate;
use App\Modules\Prescriptions\Support\RxDefaults;
use App\Modules\Sms\Models\SmsLog;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;

function twoSessionSchedule(int $limit = 1): array
{
    return array_map(fn (array $day): array => [
        ...$day,
        'sessions' => [
            ['opens_at' => '09:00', 'closes_at' => '12:00', 'limit' => $limit],
            ['opens_at' => '17:00', 'closes_at' => '21:00', 'limit' => $limit],
        ],
    ], ChamberFactory::schedule([], '09:00', '21:00'));
}

function sessionChamber(array $attributes = [], array $doctor = []): Chamber
{
    return Chamber::factory()->create([
        'doctor_id' => Doctor::factory()->create($doctor)->id,
        'auto_confirm' => true,
        'slot_minutes' => 15,
        'daily_limit' => 0,
        'schedule' => twoSessionSchedule(),
        ...$attributes,
    ]);
}

function sessionBooking(Chamber $chamber, array $overrides = []): array
{
    return [
        'chamber_id' => $chamber->id,
        'date' => CarbonImmutable::now()->addDay()->toDateString(),
        'patient_name' => 'Karim Uddin',
        'patient_phone' => '01712345678',
        'patient_gender' => 'male',
        'patient_age' => 40,
        ...$overrides,
    ];
}

beforeEach(function (): void {
    $this->seed(CatalogSeeder::class);
});

it('auto confirms up to the session limit and leaves later bookings pending', function (): void {
    $chamber = sessionChamber();

    $first = $this->postJson('/api/v1/appointments', sessionBooking($chamber, ['session' => 0, 'patient_phone' => '01711111111']))->assertCreated();
    $second = $this->postJson('/api/v1/appointments', sessionBooking($chamber, ['session' => 0, 'patient_phone' => '01722222222']))->assertCreated();
    $evening = $this->postJson('/api/v1/appointments', sessionBooking($chamber, ['session' => 1, 'patient_phone' => '01733333333']))->assertCreated();

    expect($first->json('data.status'))->toBe('confirmed')
        ->and($first->json('data.serial'))->toBe(1)
        ->and($first->json('data.expected_time'))->toBe('09:00')
        ->and($second->json('data.status'))->toBe('pending')
        ->and($second->json('data.serial'))->toBeNull()
        ->and($evening->json('data.status'))->toBe('confirmed')
        ->and($evening->json('data.serial'))->toBe(2)
        ->and($evening->json('data.expected_time'))->toBe('17:00')
        ->and($evening->json('data.session'))->toBe(1);

    $this->postJson('/api/v1/appointments', sessionBooking($chamber, ['session' => 2, 'patient_phone' => '01744444444']))
        ->assertUnprocessable()->assertJsonValidationErrors('session');
});

it('lists the sessions of each bookable date', function (): void {
    $chamber = sessionChamber();
    $tomorrow = CarbonImmutable::now()->addDay()->toDateString();

    $day = collect($this->getJson("/api/v1/chambers/{$chamber->id}/availability")->assertOk()->json('data'))->firstWhere('date', $tomorrow);

    expect($day['sessions'])->toHaveCount(2)
        ->and($day['sessions'][1])->toMatchArray(['index' => 1, 'opens_at' => '17:00', 'closes_at' => '21:00']);
});

it('requires a limit for every session and rejects overlapping sessions', function (): void {
    $user = User::factory()->create();
    Doctor::factory()->create(['user_id' => $user->id]);

    $payload = fn (array $schedule): array => [
        'name' => 'Session Clinic', 'area' => 'gulshan', 'address' => 'Road 12, House 4', 'phone' => '01712345678', 'fee' => 900,
        'slot_minutes' => 20, 'daily_limit' => 0, 'advance_days' => 7, 'auto_confirm' => true, 'schedule' => $schedule,
    ];

    $missing = twoSessionSchedule();
    unset($missing[0]['sessions'][0]['limit']);
    $this->actingAs($user)->post('/dashboard/chambers', $payload($missing))->assertSessionHasErrors('schedule.0.sessions.0.limit');

    $this->actingAs($user)->post('/dashboard/chambers', $payload(ChamberFactory::schedule([], '09:00', '21:00')))->assertSessionHasErrors('schedule.0.sessions');

    $overlap = twoSessionSchedule();
    $overlap[0]['sessions'][1]['opens_at'] = '11:00';
    $this->actingAs($user)->post('/dashboard/chambers', $payload($overlap))->assertSessionHasErrors('schedule.0.sessions');

    $this->actingAs($user)->post('/dashboard/chambers', $payload(twoSessionSchedule(25)))->assertSessionHasNoErrors();

    $saved = Chamber::query()->where('name', 'Session Clinic')->firstOrFail()->schedule[0];

    expect($saved['opens_at'])->toBe('09:00')
        ->and($saved['closes_at'])->toBe('21:00')
        ->and($saved['sessions'][1]['limit'])->toBe(25);
});

it('emails the patient with the designed templates when an email is given', function (): void {
    Mail::fake();
    $chamber = sessionChamber();

    $this->postJson('/api/v1/appointments', sessionBooking($chamber, ['patient_email' => 'karim@example.com']))->assertCreated();
    $this->postJson('/api/v1/appointments', sessionBooking($chamber, ['patient_phone' => '01755555555']))->assertCreated();

    Mail::assertQueued(AppointmentMail::class, 1);
    Mail::assertQueued(AppointmentMail::class, fn (AppointmentMail $mail): bool => $mail->kind === 'confirmed'
        && $mail->hasTo('karim@example.com')
        && $mail->data['serial'] !== null
        && str_contains($mail->render(), $mail->data['reference']));

    expect(SmsLog::query()->where('kind', 'confirmed')->count())->toBe(1);
});

it('renders every email template', function (string $kind): void {
    $data = [
        'reference' => 'APT-TEST', 'patient' => 'Karim', 'doctor' => 'Dr. Test', 'date' => 'Thursday, 12 November 2026', 'short_date' => 'Thu, 12 November',
        'serial' => '5', 'time' => '10:00 AM', 'line' => 'Serial 5, around 10:00 AM', 'session' => 'Morning, 9:00 AM to 12:00 PM', 'chamber' => 'Test Clinic',
        'address' => 'Dhanmondi, Dhaka', 'fee' => 'BDT 800', 'phone' => '01700000000', 'profile_url' => 'https://example.test/doctors/x',
        'book_url' => 'https://example.test/doctors/x/book', 'previous' => ['date' => 'Wed, 11 November', 'line' => 'Serial 2'],
    ];

    expect((new AppointmentMail($kind, $data, 'en'))->render())->toContain('APT-TEST')->toContain('Dr. Test');
})->with(['confirmed', 'received', 'rescheduled', 'cancelled']);

it('renders the verification and follow-up templates', function (): void {
    expect((new VerificationCodeMail('Dr. Test', '482913', 10))->render())->toContain('482913');

    $html = (new FollowUpReminderMail([
        'doctor' => 'Dr. Test', 'patient' => 'Karim', 'date' => 'Friday, 13 November 2026', 'last_visit' => 'Friday, 30 October 2026',
        'note' => 'Bring the ECG report', 'days' => 1, 'days_label' => '1', 'book_url' => null,
    ], 'en'))->render();

    expect($html)->toContain('Friday, 13 November 2026')->toContain('Bring the ECG report');
});

it('answers a booking in Bangla unless the visitor chose English or the mobile app is in English', function (array $cookies, array $headers, string $expected): void {
    $this->withUnencryptedCookies($cookies)->withCredentials()
        ->postJson('/api/v1/appointments', sessionBooking(sessionChamber()), $headers)->assertCreated();

    expect(SmsLog::query()->where('kind', 'confirmed')->sole()->body)->toContain($expected);
})->with([
    'website, nothing chosen' => [[], ['Accept-Language' => 'en', 'referer' => 'http://localhost/doctors/x'], 'নিশ্চিত হয়েছে'],
    'website, English chosen' => [['locale' => 'en'], ['Accept-Language' => 'en', 'referer' => 'http://localhost/doctors/x'], 'is confirmed'],
    'mobile app in English' => [[], ['Accept-Language' => 'en'], 'is confirmed'],
    'mobile app in Bangla' => [[], ['Accept-Language' => 'bn'], 'নিশ্চিত হয়েছে'],
]);

it('respects the notification switches of the doctor', function (): void {
    Mail::fake();
    $chamber = sessionChamber([], ['notification_settings' => ['appointment_sms' => false, 'appointment_email' => false]]);

    $this->postJson('/api/v1/appointments', sessionBooking($chamber, ['patient_email' => 'karim@example.com']))->assertCreated();

    Mail::assertNothingQueued();
    expect(SmsLog::query()->count())->toBe(0);
});

it('saves notification settings from the settings page', function (): void {
    $user = User::factory()->create();
    $doctor = Doctor::factory()->create(['user_id' => $user->id]);

    $this->actingAs($user)->get('/dashboard/settings')->assertInertia(fn (Assert $page) => $page
        ->where('settings.notifications.confirmed_sms', true)
        ->where('settings.notifications.follow_up_sms', false)
        ->where('settings.notifications.follow_up_days_before', 1));

    $this->actingAs($user)->put('/dashboard/settings', ['accepts_appointments' => true, 'follow_up_sms' => true, 'follow_up_days_before' => 3])->assertSessionHasNoErrors();
    $this->actingAs($user)->put('/dashboard/settings', ['accepts_appointments' => true, 'follow_up_days_before' => 9])->assertSessionHasErrors('follow_up_days_before');

    expect($doctor->refresh()->notification_settings)->toMatchArray(['follow_up_sms' => true, 'follow_up_days_before' => 3, 'appointment_email' => true]);
});

it('derives the follow-up date from the prescription content', function (): void {
    expect(FollowUpDate::resolve(['followUp' => ['mode' => 'after', 'value' => '2', 'unit' => 'week']], '2026-11-01'))->toBe('2026-11-15')
        ->and(FollowUpDate::resolve(['followUp' => ['mode' => 'after', 'value' => '1', 'unit' => 'month']], '2026-01-31'))->toBe('2026-02-28')
        ->and(FollowUpDate::resolve(['followUp' => ['mode' => 'date', 'date' => '2026-12-05']], '2026-11-01'))->toBe('2026-12-05')
        ->and(FollowUpDate::resolve(['followUp' => ['mode' => 'as_needed']], '2026-11-01'))->toBeNull()
        ->and(FollowUpDate::resolve(['followUp' => ['mode' => 'after', 'value' => 'x']], '2026-11-01'))->toBeNull();
});

it('sends follow-up reminders once, on the configured day', function (): void {
    Mail::fake();
    $doctor = Doctor::factory()->create(['notification_settings' => ['follow_up_sms' => true, 'follow_up_email' => true, 'follow_up_days_before' => 1]]);
    $chamber = Chamber::factory()->create(['doctor_id' => $doctor->id]);
    $patient = sharedPatient($doctor, ['code' => 'P-1', 'name' => 'Karim', 'phone' => '01712345678', 'gender' => 'male']);
    $appointment = Appointment::factory()->create(['doctor_id' => $doctor->id, 'chamber_id' => $chamber->id, 'patient_email' => 'karim@example.com']);
    $today = CarbonImmutable::now()->startOfDay();

    $make = fn (int $days, array $extra = []) => Prescription::query()->create([
        'doctor_id' => $doctor->id, 'patient_id' => $patient->id, 'appointment_id' => $appointment->id, 'status' => 'finalized',
        'date' => $today->subDays(7)->toDateString(),
        'content' => [...RxDefaults::content(), 'followUp' => ['mode' => 'date', 'value' => '', 'unit' => 'day', 'date' => $today->addDays($days)->toDateString(), 'note' => 'Bring reports']],
        ...$extra,
    ]);

    $due = $make(1);
    $later = $make(4);
    $make(1, ['status' => 'draft']);

    expect($due->follow_up_date->toDateString())->toBe($today->addDay()->toDateString());

    $this->artisan('prescriptions:follow-up-reminders')->assertSuccessful();
    $this->artisan('prescriptions:follow-up-reminders')->assertSuccessful();

    expect(SmsLog::query()->where('kind', 'follow_up')->count())->toBe(1)
        ->and($due->refresh()->follow_up_reminded_at)->not->toBeNull()
        ->and($later->refresh()->follow_up_reminded_at)->toBeNull();

    Mail::assertQueued(FollowUpReminderMail::class, 1);
    Mail::assertQueued(FollowUpReminderMail::class, fn (FollowUpReminderMail $mail): bool => $mail->hasTo('karim@example.com') && $mail->data['note'] === 'Bring reports' && $mail->locale === 'bn');
});
