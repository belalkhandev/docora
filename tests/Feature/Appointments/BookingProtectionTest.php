<?php

declare(strict_types=1);

use App\Modules\Appointments\Models\Appointment;
use App\Modules\Appointments\Services\BookingGuard;
use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Chambers\Database\Factories\ChamberFactory;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Sms\Models\SmsLog;
use App\Modules\Sms\Support\OtpCode;
use Carbon\CarbonImmutable;

function guardedChamber(): Chamber
{
    return Chamber::factory()->create(['doctor_id' => Doctor::factory()->create()->id, 'schedule' => ChamberFactory::schedule([], '00:00', '23:59')]);
}

function guardedBooking(Chamber $chamber, array $overrides = []): array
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

it('stops one mobile number after the daily booking limit', function (): void {
    foreach (range(1, 3) as $number) {
        $this->postJson('/api/v1/appointments', guardedBooking(guardedChamber()))->assertCreated();
    }

    $this->postJson('/api/v1/appointments', guardedBooking(guardedChamber(), ['patient_phone' => '+880 1712-345678']))
        ->assertUnprocessable()->assertJsonValidationErrors('patient_phone');
    $this->postJson('/api/v1/appointments', guardedBooking(guardedChamber(), ['patient_phone' => '01812345678']))->assertCreated();

    $this->travel(25)->hours();
    $this->postJson('/api/v1/appointments', guardedBooking(guardedChamber()))->assertCreated();
});

it('stops one connection after the daily booking limit', function (): void {
    config(['docora.booking.daily_per_ip' => 2]);

    $this->postJson('/api/v1/appointments', guardedBooking(guardedChamber()))->assertCreated();
    $this->postJson('/api/v1/appointments', guardedBooking(guardedChamber(), ['patient_phone' => '01812345678']))->assertCreated();
    $this->postJson('/api/v1/appointments', guardedBooking(guardedChamber(), ['patient_phone' => '01912345678']))->assertUnprocessable();
});

it('rejects a booking that fills the hidden bot field', function (): void {
    $this->postJson('/api/v1/appointments', guardedBooking(guardedChamber(), ['website' => 'http://spam.test']))->assertUnprocessable();

    expect(Appointment::query()->count())->toBe(0);
});

it('needs no code until the admin turns it on', function (): void {
    $this->postJson('/api/v1/appointments/otp', ['patient_phone' => '01712345678'])->assertOk()->assertJsonPath('data.required', false);
    $this->postJson('/api/v1/appointments', guardedBooking(guardedChamber()))->assertCreated();

    expect(SmsLog::query()->where('kind', 'verification')->exists())->toBeFalse();
});

it('books only with the code once it is required, and uses each code once', function (): void {
    app(BookingGuard::class)->setOtpRequired(true);
    $chamber = guardedChamber();

    $this->postJson('/api/v1/appointments', guardedBooking($chamber))->assertUnprocessable()->assertJsonValidationErrors('otp_code');
    $this->postJson('/api/v1/appointments/otp', ['patient_phone' => '01712345678'])->assertOk()->assertJsonPath('data.required', true);
    $this->postJson('/api/v1/appointments', guardedBooking($chamber, ['otp_code' => '000000']))->assertUnprocessable()->assertJsonValidationErrors('otp_code');
    $this->postJson('/api/v1/appointments', guardedBooking($chamber, ['otp_code' => '123456', 'patient_phone' => '01812345678']))->assertUnprocessable();

    $this->postJson('/api/v1/appointments', guardedBooking($chamber, ['otp_code' => '123456']))->assertCreated();
    $this->postJson('/api/v1/appointments', guardedBooking(guardedChamber(), ['otp_code' => '123456']))->assertUnprocessable()->assertJsonValidationErrors('otp_code');
});

it('keeps the code usable when the booking itself fails', function (): void {
    app(BookingGuard::class)->setOtpRequired(true);
    $chamber = guardedChamber();
    $this->postJson('/api/v1/appointments/otp', ['patient_phone' => '01712345678'])->assertOk();

    $this->postJson('/api/v1/appointments', guardedBooking($chamber, ['otp_code' => '123456', 'date' => CarbonImmutable::now()->addDays(90)->toDateString()]))
        ->assertUnprocessable()->assertJsonValidationErrors('date');
    $this->postJson('/api/v1/appointments', guardedBooking($chamber, ['otp_code' => '123456']))->assertCreated();
});

it('shows the code field on the booking page only when required', function (): void {
    $chamber = guardedChamber();
    $url = "/doctors/{$chamber->doctor->slug}/book";

    $this->withUnencryptedCookie('locale', 'en')->get($url)->assertOk()->assertSee('otpRequired'.chr(92).'u0022:false', false);

    app(BookingGuard::class)->setOtpRequired(true);

    $this->withUnencryptedCookie('locale', 'en')->get($url)->assertOk()->assertSee('otpRequired'.chr(92).'u0022:true', false);
});

it('lets the admin switch the booking code on and off', function (): void {
    $this->actingAs(User::factory()->role(UserRole::Admin)->create());
    $payload = ['rate_non_masking' => 0.5, 'rate_masking' => 1, 'min_purchase' => 100, 'payment_note' => ''];

    $this->put('/admin/sms/settings', [...$payload, 'booking_otp_required' => true])->assertSessionHasNoErrors();
    expect(app(BookingGuard::class)->otpRequired())->toBeTrue();

    $this->put('/admin/sms/settings', $payload)->assertSessionHasNoErrors();
    expect(app(BookingGuard::class)->otpRequired())->toBeTrue();

    $this->put('/admin/sms/settings', [...$payload, 'booking_otp_required' => false])->assertSessionHasNoErrors();
    expect(app(BookingGuard::class)->otpRequired())->toBeFalse();
});

it('uses the fixed code only on local and test machines', function (): void {
    expect(OtpCode::generate())->toBe('123456');

    foreach (['staging', 'production', 'demo'] as $environment) {
        $this->app->detectEnvironment(fn (): string => $environment);

        expect(collect(range(1, 5))->map(fn () => OtpCode::generate())->unique()->count())->toBeGreaterThan(1);
    }

    $this->app->detectEnvironment(fn (): string => 'testing');
});

it('caps the codes sent to one mobile number in a day', function (): void {
    config(['docora.otp.daily_per_phone' => 2]);
    app(BookingGuard::class)->setOtpRequired(true);

    foreach (range(1, 2) as $attempt) {
        $this->postJson('/api/v1/appointments/otp', ['patient_phone' => '01712345678'])->assertOk();
        $this->travel(61)->seconds();
    }

    $this->postJson('/api/v1/appointments/otp', ['patient_phone' => '01712345678'])->assertUnprocessable();

    expect(SmsLog::query()->where('recipient', '01712345678')->count())->toBe(2);
});
