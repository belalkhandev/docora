<?php

declare(strict_types=1);

use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Billing\Models\BillingPrice;
use App\Modules\Billing\Models\DoctorInvoice;
use App\Modules\Billing\Services\DoctorBillingService;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Enums\DoctorStatus;
use App\Modules\Doctors\Models\Doctor;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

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

    expect($invoice->total)->toBe(1000.0 + 1000 * 3)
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
    $doctor = Doctor::factory()->create(['user_id' => $user->id, 'appointments_until' => now()->addDays(5)]);
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    $this->actingAs($user)->post('/dashboard/billing', [
        'features' => ['appointments'], 'months' => 2, 'method' => 'bkash', 'transaction_ref' => 'RENEW1',
    ])->assertRedirect();

    $invoice = DoctorInvoice::query()->firstOrFail();
    expect($invoice->kind)->toBe('renewal')->and($invoice->total)->toBe(1000.0);

    app(DoctorBillingService::class)->review($invoice->id, $admin->id, true, null);

    expect($doctor->refresh()->appointments_until->between(now()->addDays(5)->addMonths(2)->subMinute(), now()->addDays(5)->addMonths(2)->addMinute()))->toBeTrue();
});

it('closes online booking when the appointments subscription has ended', function (): void {
    $this->seed(CatalogSeeder::class);
    $active = Doctor::factory()->create();
    $ended = Doctor::factory()->create(['appointments_until' => now()->subDays(8)]);

    $this->artisan('billing:expire')->assertSuccessful();

    expect($active->refresh()->accepts_appointments)->toBeTrue()
        ->and($ended->refresh()->accepts_appointments)->toBeFalse();
});

it('only opens renewal in the last seven days before a plan ends', function (): void {
    $this->seed(CatalogSeeder::class);
    $user = User::factory()->create(['role' => UserRole::Doctor, 'email_verified_at' => now(), 'phone_verified_at' => now()]);
    $doctor = Doctor::factory()->create(['user_id' => $user->id, 'appointments_until' => now()->addDays(20)]);
    $payload = ['features' => ['appointments'], 'months' => 1, 'method' => 'bkash', 'transaction_ref' => 'EARLY1'];

    $this->actingAs($user)->post('/dashboard/billing', $payload)->assertSessionHasErrors('features');
    expect(DoctorInvoice::query()->count())->toBe(0);

    $doctor->update(['appointments_until' => now()->addDays(6)]);
    $this->actingAs($user)->post('/dashboard/billing', $payload)->assertSessionHasNoErrors();
    expect(DoctorInvoice::query()->count())->toBe(1);
});

it('keeps a plan usable for seven days after it ends, then locks it', function (): void {
    $this->seed(CatalogSeeder::class);
    $user = User::factory()->create(['role' => UserRole::Doctor, 'email_verified_at' => now(), 'phone_verified_at' => now()]);
    $doctor = Doctor::factory()->create(['user_id' => $user->id, 'appointments_until' => now()->subDays(3)]);

    $this->actingAs($user)->get('/dashboard/appointments')->assertOk();
    $this->actingAs($user)->get('/dashboard/billing')->assertInertia(fn ($page) => $page
        ->component('Dashboard/Billing/Index')->where('access.features.appointments.state', 'grace')->where('access.features.appointments.renewable', true));

    $doctor->update(['appointments_until' => now()->subDays(9)]);
    $this->actingAs($user)->get('/dashboard/appointments')->assertRedirect('/dashboard/billing');
    $this->actingAs($user)->get('/dashboard/billing')->assertInertia(fn ($page) => $page->where('access.features.appointments.state', 'locked'));
});

it('records the sender number and receipt for mobile payments and requires bank details for bank payments', function (): void {
    Storage::fake('local');
    [$user, $doctor] = onboardingDoctor();
    $base = ['features' => ['appointments'], 'months' => 1, 'transaction_ref' => 'TX556677'];

    $this->actingAs($user)->post('/dashboard/billing', [...$base, 'method' => 'bank'])->assertSessionHasErrors(['bank_name', 'account_name', 'account_no']);

    $this->actingAs($user)->post('/dashboard/billing', [
        ...$base, 'method' => 'bkash', 'sender_phone' => '01711223344', 'attachment' => UploadedFile::fake()->image('receipt.png'),
    ])->assertSessionHasNoErrors();

    $invoice = DoctorInvoice::query()->where('doctor_id', $doctor->id)->firstOrFail();
    expect($invoice->sender_phone)->toBe('01711223344')->and($invoice->bank_name)->toBeNull();
    Storage::disk('local')->assertExists($invoice->attachment_path);

    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $this->actingAs($admin)->get("/admin/invoices/{$invoice->id}/attachment")->assertOk();
    $this->actingAs($user)->get("/admin/invoices/{$invoice->id}/attachment")->assertForbidden();
});

it('stores the bank details of a bank payment', function (): void {
    [$user, $doctor] = onboardingDoctor();

    $this->actingAs($user)->post('/dashboard/billing', [
        'features' => ['appointments'], 'months' => 2, 'method' => 'bank', 'transaction_ref' => 'BANK99887',
        'bank_name' => 'City Bank', 'account_name' => 'Nadia Karim', 'account_no' => '1234567890', 'sender_phone' => '01700000000',
    ])->assertSessionHasNoErrors();

    $invoice = DoctorInvoice::query()->where('doctor_id', $doctor->id)->firstOrFail();
    expect($invoice->bank_name)->toBe('City Bank')->and($invoice->account_name)->toBe('Nadia Karim')->and($invoice->account_no)->toBe('1234567890')->and($invoice->sender_phone)->toBeNull();
});

it('gives appointments free with prescriptions and opens both after approval', function (): void {
    [$user, $doctor] = onboardingDoctor();
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    $this->actingAs($user)->post('/dashboard/billing', [
        'features' => ['prescriptions'], 'months' => 2, 'method' => 'nagad', 'transaction_ref' => 'TX55555',
    ])->assertRedirect();

    $invoice = DoctorInvoice::query()->firstOrFail();

    expect($invoice->total)->toBe(1000.0 + 1000 * 2);

    $this->actingAs($admin)->patch("/admin/invoices/{$invoice->id}", ['action' => 'approve'])->assertRedirect();

    $doctor->refresh();
    expect($doctor->prescriptions_until?->isFuture())->toBeTrue()
        ->and($doctor->appointments_until?->isFuture())->toBeTrue()
        ->and($doctor->accepts_appointments)->toBeTrue();
});

it('bills the prices set in the admin pricing, discounts included', function (): void {
    [$user, $doctor] = onboardingDoctor();

    BillingPrice::query()->where('product', 'profile')->update(['amount' => 1200]);
    BillingPrice::query()->where('product', 'prescriptions')->update(['amount' => 900, 'discount_type' => 'percent', 'discount_value' => 50]);

    $this->actingAs($user)->post('/dashboard/billing', [
        'features' => ['prescriptions'], 'months' => 2, 'method' => 'bkash', 'transaction_ref' => 'TX77777',
    ])->assertRedirect();

    expect(DoctorInvoice::query()->firstOrFail()->total)->toBe(1200.0 + 450 * 2);
    $this->withUnencryptedCookie('locale', 'en')->get('/join-as-doctor')->assertSee('৳1,200')->assertSee('৳450');
});

it('labels the profile fee as yearly when the admin sets a yearly term', function (): void {
    [$user] = onboardingDoctor();

    BillingPrice::query()->where('product', 'profile')->update(['term' => 'yearly']);

    $this->actingAs($user)->post('/dashboard/billing', [
        'features' => ['appointments'], 'months' => 1, 'method' => 'bkash', 'transaction_ref' => 'TX88888',
    ])->assertRedirect();

    expect(DoctorInvoice::query()->firstOrFail()->items[0]['label'])->toBe('Doctor profile (yearly)');
    $this->withUnencryptedCookie('locale', 'en')->get('/join-as-doctor')->assertSee('/year')->assertDontSee('/lifetime')->assertSee('a year');
});

it('shows the original price struck through with a percent badge during a discount', function (): void {
    BillingPrice::query()->where('product', 'appointments')->update(['discount_type' => 'percent', 'discount_value' => 20]);
    BillingPrice::query()->where('product', 'profile')->update(['discount_type' => 'free']);

    $this->withUnencryptedCookie('locale', 'en')->get('/join-as-doctor')
        ->assertSee('line-through', false)
        ->assertSee('৳500')
        ->assertSee('৳400')
        ->assertSee('20% off')
        ->assertSee('Free');
});
