<?php

declare(strict_types=1);

use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Billing\Models\DoctorInvoice;
use App\Modules\Billing\Services\DoctorBillingService;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Enums\DoctorStatus;
use App\Modules\Doctors\Models\Doctor;

function onboardingDoctor(array $state = [], bool $complete = true): array
{
    test()->seed(CatalogSeeder::class);

    $user = User::factory()->create(['role' => UserRole::Doctor, 'email_verified_at' => now(), 'phone_verified_at' => now()]);
    $doctor = Doctor::factory()->unpaid()->create(['user_id' => $user->id, 'profile_photo_url' => 'https://example.com/p.jpg', ...$state]);

    if ($complete) {
        Chamber::factory()->create(['doctor_id' => $doctor->id]);
    }

    return [$user, $doctor];
}

it('sends a doctor with an incomplete profile to the profile page', function (): void {
    [$user] = onboardingDoctor(['bio' => null], complete: false);

    $this->actingAs($user)->get('/dashboard')->assertRedirect('/dashboard/profile');
    $this->actingAs($user)->get('/dashboard/appointments')->assertRedirect('/dashboard/profile');
    $this->actingAs($user)->get('/dashboard/profile')->assertOk();
    $this->actingAs($user)->get('/dashboard/billing')->assertOk();
});

it('sends a completed but unpaid doctor to billing and blocks every feature', function (): void {
    [$user] = onboardingDoctor();

    $this->actingAs($user)->get('/dashboard')->assertRedirect('/dashboard/billing');
    $this->actingAs($user)->get('/dashboard/appointments')->assertRedirect('/dashboard/billing');
    $this->actingAs($user)->get('/dashboard/prescriptions')->assertRedirect('/dashboard/billing');
    $this->actingAs($user)->getJson('/dashboard/rx-api/patients')->assertForbidden()->assertJsonPath('code', 'onboarding_required');
});

it('creates a pending invoice with the profile fee and the chosen monthly features', function (): void {
    [$user, $doctor] = onboardingDoctor();

    $this->actingAs($user)->post('/dashboard/billing', [
        'features' => ['appointments', 'prescriptions'], 'months' => 3, 'method' => 'bkash', 'transaction_ref' => 'TX12345',
    ])->assertRedirect();

    $invoice = DoctorInvoice::query()->where('doctor_id', $doctor->id)->firstOrFail();

    expect($invoice->total)->toBe(2000.0 + 500 * 3 + 1000 * 3)
        ->and($invoice->kind)->toBe('onboarding')
        ->and($invoice->status->value)->toBe('pending');

    $this->actingAs($user)->postJson('/dashboard/billing', [
        'features' => ['appointments'], 'months' => 1, 'method' => 'bkash', 'transaction_ref' => 'TX99999',
    ])->assertUnprocessable();
});

it('refuses payment while the profile is incomplete', function (): void {
    [$user] = onboardingDoctor(['bio' => null], complete: false);

    $this->actingAs($user)->postJson('/dashboard/billing', [
        'features' => ['appointments'], 'months' => 1, 'method' => 'bkash', 'transaction_ref' => 'TX12345',
    ])->assertUnprocessable();
});

it('opens features only after payment approval and admin publishing', function (): void {
    [$user, $doctor] = onboardingDoctor();
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    $this->actingAs($user)->post('/dashboard/billing', [
        'features' => ['appointments'], 'months' => 1, 'method' => 'nagad', 'transaction_ref' => 'TX12345',
    ])->assertRedirect();

    $invoice = DoctorInvoice::query()->firstOrFail();

    $this->actingAs($admin)->patch("/admin/invoices/{$invoice->id}", ['action' => 'approve'])->assertRedirect();

    $doctor->refresh();
    expect($doctor->profile_paid_at)->not->toBeNull()
        ->and($doctor->appointments_until?->isFuture())->toBeTrue()
        ->and($doctor->prescriptions_until)->toBeNull();

    $this->actingAs($user)->get('/dashboard/appointments')->assertRedirect('/dashboard/billing');

    $this->actingAs($admin)->patch("/admin/doctors/{$doctor->id}/status", ['status' => DoctorStatus::Published->value]);

    $this->actingAs($user)->get('/dashboard/appointments')->assertOk();
    $this->actingAs($user)->get('/dashboard/prescriptions')->assertRedirect('/dashboard/billing');
    $this->actingAs($user)->getJson('/dashboard/rx-api/patients')->assertForbidden()->assertJsonPath('code', 'subscription_required');
});

it('does not publish a doctor who has not paid the profile fee', function (): void {
    [, $doctor] = onboardingDoctor();
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    $this->actingAs($admin)->patchJson("/admin/doctors/{$doctor->id}/status", ['status' => DoctorStatus::Published->value])->assertUnprocessable();

    expect($doctor->refresh()->status)->toBe(DoctorStatus::Pending);
});

it('renews a monthly feature from the doctor panel and extends from the current end date', function (): void {
    $this->seed(CatalogSeeder::class);
    $user = User::factory()->create(['role' => UserRole::Doctor, 'email_verified_at' => now(), 'phone_verified_at' => now()]);
    $doctor = Doctor::factory()->create(['user_id' => $user->id, 'appointments_until' => now()->addDays(10)]);
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    $this->actingAs($user)->post('/dashboard/billing', [
        'features' => ['appointments'], 'months' => 2, 'method' => 'bank', 'transaction_ref' => 'RENEW1',
    ])->assertRedirect();

    $invoice = DoctorInvoice::query()->firstOrFail();
    expect($invoice->kind)->toBe('renewal')->and($invoice->total)->toBe(1000.0);

    app(DoctorBillingService::class)->review($invoice->id, $admin->id, true, null);

    expect($doctor->refresh()->appointments_until->between(now()->addDays(10)->addMonths(2)->subMinute(), now()->addDays(10)->addMonths(2)->addMinute()))->toBeTrue();
});

it('closes online booking when the appointments subscription has ended', function (): void {
    $this->seed(CatalogSeeder::class);
    $active = Doctor::factory()->create();
    $ended = Doctor::factory()->create(['appointments_until' => now()->subDay()]);

    $this->artisan('billing:expire')->assertSuccessful();

    expect($active->refresh()->accepts_appointments)->toBeTrue()
        ->and($ended->refresh()->accepts_appointments)->toBeFalse();
});
