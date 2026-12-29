<?php

use App\Modules\Appointments\Models\Appointment;
use App\Modules\Appointments\Services\SerialIssuer;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Sms\Models\SmsLog;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->seed(CatalogSeeder::class);
});

function reminderAppointment(Doctor $doctor, Chamber $chamber, string $date, array $attributes = []): Appointment
{
    static $serial = 0;

    return Appointment::factory()->create([
        'doctor_id' => $doctor->id,
        'chamber_id' => $chamber->id,
        'date' => $date,
        'status' => 'confirmed',
        'serial' => ++$serial,
        'expected_time' => '10:15:00',
        ...$attributes,
    ]);
}

it('reminds confirmed patients of tomorrow once, in the evening run', function (): void {
    $doctor = Doctor::factory()->create(['notification_settings' => ['reminder_sms' => true]]);
    $chamber = Chamber::factory()->create(['doctor_id' => $doctor->id, 'name' => 'Popular Diagnostic']);
    $tomorrow = CarbonImmutable::now()->addDay()->toDateString();

    $due = reminderAppointment($doctor, $chamber, $tomorrow, ['patient_phone' => '01711111111']);
    reminderAppointment($doctor, $chamber, $tomorrow, ['status' => 'pending', 'serial' => null, 'patient_phone' => '01722222222']);
    reminderAppointment($doctor, $chamber, $tomorrow, ['status' => 'cancelled', 'patient_phone' => '01733333333']);
    reminderAppointment($doctor, $chamber, CarbonImmutable::now()->toDateString(), ['patient_phone' => '01744444444']);

    $this->artisan('appointments:reminders day_before')->assertSuccessful();
    $this->artisan('appointments:reminders day_before')->assertSuccessful();

    $logs = SmsLog::query()->where('kind', 'reminder')->get();

    expect($logs)->toHaveCount(1)
        ->and($logs->first()->recipient)->toBe('01711111111')
        ->and($logs->first()->appointment_id)->toBe($due->id)
        ->and($logs->first()->body)->toContain('Popular Diagnostic')
        ->and($due->refresh()->reminded_at)->not->toBeNull();
});

it('reminds again after the appointment gets a new serial', function (): void {
    $doctor = Doctor::factory()->create(['notification_settings' => ['reminder_sms' => true]]);
    $chamber = Chamber::factory()->create(['doctor_id' => $doctor->id]);
    $appointment = reminderAppointment($doctor, $chamber, CarbonImmutable::now()->addDay()->toDateString(), ['reminded_at' => now()]);

    app(SerialIssuer::class)->issue($appointment, $chamber);
    $appointment->save();

    expect($appointment->fresh()->reminded_at)->toBeNull();
});

it('sends same day reminders only for doctors who chose the morning', function (): void {
    $morning = Doctor::factory()->create(['notification_settings' => ['reminder_sms' => true, 'reminder_timing' => 'same_day']]);
    $evening = Doctor::factory()->create(['notification_settings' => ['reminder_sms' => true, 'reminder_timing' => 'day_before']]);
    $today = CarbonImmutable::now()->toDateString();

    reminderAppointment($morning, Chamber::factory()->create(['doctor_id' => $morning->id]), $today, ['patient_phone' => '01711111111']);
    reminderAppointment($evening, Chamber::factory()->create(['doctor_id' => $evening->id]), $today, ['patient_phone' => '01722222222']);

    $this->artisan('appointments:reminders same_day')->assertSuccessful();

    expect(SmsLog::query()->where('kind', 'reminder')->pluck('recipient')->all())->toBe(['01711111111']);
});

it('sends no reminder while the doctor keeps reminders off', function (): void {
    $doctor = Doctor::factory()->create();
    reminderAppointment($doctor, Chamber::factory()->create(['doctor_id' => $doctor->id]), CarbonImmutable::now()->addDay()->toDateString());

    $this->artisan('appointments:reminders day_before')->assertSuccessful();
    $this->artisan('appointments:reminders bogus')->assertFailed();

    expect(SmsLog::query()->where('kind', 'reminder')->exists())->toBeFalse();
});

it('saves the reminder SMS settings', function (): void {
    $user = User::factory()->create(['role' => 'doctor']);
    $doctor = Doctor::factory()->create(['user_id' => $user->id]);

    $this->actingAs($user)->get('/dashboard/settings')->assertInertia(fn (Assert $page) => $page
        ->where('settings.notifications.reminder_sms', false)
        ->where('settings.notifications.reminder_timing', 'day_before'));

    $this->actingAs($user)->put('/dashboard/settings', ['accepts_appointments' => true, 'reminder_sms' => true, 'reminder_timing' => 'same_day'])->assertSessionHasNoErrors();
    $this->actingAs($user)->put('/dashboard/settings', ['accepts_appointments' => true, 'reminder_timing' => 'noon'])->assertSessionHasErrors('reminder_timing');

    expect($doctor->refresh()->notification_settings)->toMatchArray(['reminder_sms' => true, 'reminder_timing' => 'same_day', 'confirmed_sms' => true]);
});

it('writes to patients in Bangla although the site opens in English', function (): void {
    $doctor = Doctor::factory()->create(['notification_settings' => ['reminder_sms' => true]]);
    $chamber = Chamber::factory()->create(['doctor_id' => $doctor->id]);
    reminderAppointment($doctor, $chamber, CarbonImmutable::now()->addDay()->toDateString());

    $this->artisan('appointments:reminders day_before')->assertSuccessful();

    expect(SmsLog::query()->where('kind', 'reminder')->sole()->body)->toContain('মনে করিয়ে দিচ্ছি')
        ->and(app()->getLocale())->toBe('en');
});

it('confirms an appointment in the language chosen on the site, or else in Bangla', function (?string $chosen, string $expected): void {
    $doctor = Doctor::factory()->create(['user_id' => User::factory()]);
    $appointment = Appointment::factory()->create(['doctor_id' => $doctor->id, 'chamber_id' => Chamber::factory()->create(['doctor_id' => $doctor->id])->id, 'date' => CarbonImmutable::now()->addDay()->toDateString(), 'status' => 'pending']);

    $this->actingAs($doctor->user)->withUnencryptedCookies(array_filter(['locale' => $chosen]))
        ->patch("/dashboard/appointments/{$appointment->id}/status", ['status' => 'confirmed'])->assertSessionHasNoErrors();

    expect(SmsLog::query()->where('kind', 'confirmed')->sole()->body)->toContain($expected);
})->with([[null, 'নিশ্চিত হয়েছে'], ['en', 'is confirmed'], ['bn', 'নিশ্চিত হয়েছে']]);
