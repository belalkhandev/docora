<?php

declare(strict_types=1);

use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Billing\Enums\Feature;
use App\Modules\Billing\Enums\Stage;
use App\Modules\Billing\Services\DoctorAccess;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Enums\DoctorStatus;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Doctors\Services\DoctorAdminService;
use App\Modules\Organizations\Enums\MembershipStatus;
use App\Modules\Organizations\Enums\OrgRole;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationDoctor;
use App\Modules\Organizations\Models\OrganizationInvoice;
use App\Modules\Organizations\Models\OrganizationMember;
use App\Modules\Organizations\Models\OrganizationSubscription;
use App\Modules\Organizations\Services\OrganizationDirectory;
use App\Modules\Organizations\Services\OrgBillingService;
use App\Modules\Sms\Models\SmsLog;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    config(['b2b.enabled' => true]);
    $this->seed(CatalogSeeder::class);
    $this->admin = User::factory()->role(UserRole::Admin)->create();
    $this->owner = User::factory()->role(UserRole::Organization)->create(['phone' => '01811000000']);
    $this->organization = Organization::factory()->withOwner($this->owner)->create(['name' => 'Square Hospital']);
});

/** A doctor who has paid nothing themselves. */
function seatDoctor(array $attributes = []): array
{
    $user = User::factory()->create();
    $doctor = Doctor::factory()->unpaid()->create(['user_id' => $user->id, 'phone' => fake()->unique()->numerify('017########'), 'profile_photo_url' => '/storage/doctors/photo.webp', ...$attributes]);
    Chamber::factory()->create(['doctor_id' => $doctor->id]);

    return [$user, $doctor];
}

function seatMember(Organization $organization, Doctor $doctor, ?OrganizationSubscription $seat = null): OrganizationDoctor
{
    return OrganizationDoctor::query()->create([
        'organization_id' => $organization->id, 'doctor_id' => $doctor->id, 'status' => MembershipStatus::Active,
        'joined_at' => now(), 'subscription_id' => $seat?->id,
    ]);
}

function seatPlan(Organization $organization, array $attributes = []): OrganizationSubscription
{
    return OrganizationSubscription::query()->create([
        'organization_id' => $organization->id, 'feature' => 'prescriptions', 'seats' => 2, 'covers_profile_fee' => true,
        'starts_at' => now(), 'ends_at' => now()->addMonths(3), ...$attributes,
    ]);
}

function payFor($test, User $owner, array $order): OrganizationInvoice
{
    $test->actingAs($owner)->post('/org/billing', [...$order, 'method' => 'bkash', 'transaction_ref' => 'TRX'.fake()->unique()->numerify('######'), 'sender_phone' => '01811000000'])
        ->assertSessionHasNoErrors();

    return OrganizationInvoice::query()->latest('id')->firstOrFail();
}

it('runs buy, approve, assign: a doctor with no own payment gets Rx access from a seat', function (): void {
    [$user, $doctor] = seatDoctor();
    $membership = seatMember($this->organization, $doctor);
    $access = app(DoctorAccess::class);
    expect($access->stage($doctor))->toBe(Stage::Payment);

    $quote = $this->actingAs($this->owner)->getJson('/org/billing/quote?kind=new&feature=prescriptions&seats=2&months=3&covers_profile_fee=1')->assertOk()->json('data');
    expect($quote['total'])->toEqual(2 * 1000 * 3 + 2 * 1000);

    $invoice = payFor($this, $this->owner, ['kind' => 'new', 'feature' => 'prescriptions', 'seats' => 2, 'months' => 3, 'covers_profile_fee' => true]);
    expect($invoice->total)->toEqual(8000.0)->and($invoice->number)->toStartWith('ORG-');

    $this->actingAs($this->admin)->get('/admin')->assertInertia(fn (Assert $page) => $page->where('panel.pending.orgInvoices', 1));
    $this->actingAs($this->admin)->patch("/admin/org-invoices/{$invoice->id}", ['action' => 'approve'])->assertRedirect();
    $subscription = OrganizationSubscription::query()->sole();
    expect($subscription->seats)->toBe(2)->and($subscription->ends_at->isSameDay(now()->addMonths(3)))->toBeTrue();

    $this->actingAs($this->owner)->patch("/org/doctors/{$membership->id}/seat", ['subscription_id' => $subscription->id])->assertSessionHasNoErrors();

    // The seat covers the profile fee, so the doctor moves on to the normal admin review, not to payment.
    $doctor->refresh();
    expect($access->stage($doctor))->toBe(Stage::Review);
    app(DoctorAdminService::class)->setStatus($doctor, DoctorStatus::Published);

    $doctor->refresh();
    expect($access->stage($doctor))->toBe(Stage::Active)
        ->and($access->has($doctor, Feature::Prescriptions))->toBeTrue()
        ->and($access->has($doctor, Feature::Appointments))->toBeTrue()
        ->and($doctor->accepts_appointments)->toBeTrue()
        ->and($doctor->prescriptions_until)->toBeNull();

    $this->actingAs($user)->get('/dashboard')->assertInertia(fn (Assert $page) => $page
        ->where('panel.doctor.access.stage', 'active')
        ->where('panel.doctor.access.features.prescriptions.paidBy', 'Square Hospital'));
    $this->actingAs($user)->get('/dashboard/prescriptions')->assertOk();
});

it('keeps a seat-only doctor bookable through the nightly expiry run', function (): void {
    [, $seated] = seatDoctor(['status' => DoctorStatus::Published, 'profile_paid_at' => now(), 'accepts_appointments' => true]);
    [, $lapsed] = seatDoctor(['status' => DoctorStatus::Published, 'profile_paid_at' => now(), 'accepts_appointments' => true]);
    seatMember($this->organization, $seated, seatPlan($this->organization, ['feature' => 'appointments']));

    $this->artisan('billing:expire')->assertSuccessful();

    expect($seated->fresh()->accepts_appointments)->toBeTrue()
        ->and($lapsed->fresh()->accepts_appointments)->toBeFalse();
});

it('locks a seat after expiry plus grace, while the doctor\'s own payment still wins', function (): void {
    [, $doctor] = seatDoctor(['status' => DoctorStatus::Published, 'profile_paid_at' => now()]);
    $plan = seatPlan($this->organization, ['ends_at' => now()->subDays(3)]);
    seatMember($this->organization, $doctor, $plan);
    $access = app(DoctorAccess::class);

    expect($access->featureState($doctor, Feature::Prescriptions)['state'])->toBe('grace')
        ->and($access->has($doctor, Feature::Prescriptions))->toBeTrue();

    $plan->update(['ends_at' => now()->subDays((int) config('billing.grace_days') + 1)]);
    app(OrganizationDirectory::class)->forget($doctor->id);
    expect($access->has($doctor, Feature::Prescriptions))->toBeFalse()
        ->and($access->featureState($doctor, Feature::Prescriptions)['state'])->toBe('locked');

    $doctor->update(['prescriptions_until' => now()->addMonth()]);
    $state = $access->featureState($doctor->fresh(), Feature::Prescriptions);
    expect($state['active'])->toBeTrue()->and($state['paidBy'])->toBeNull();

    // A seat that ends later than the doctor's own date shows the organization as payer, and the doctor may still pay.
    $plan->update(['ends_at' => now()->addMonths(6)]);
    app(OrganizationDirectory::class)->forget($doctor->id);
    $state = $access->featureState($doctor->fresh(), Feature::Prescriptions);
    expect($state['paidBy'])->toBe('Square Hospital')->and($state['renewable'])->toBeTrue();
});

it('applies an approval only once, even when it is approved twice', function (): void {
    $plan = seatPlan($this->organization);
    $before = $plan->ends_at->copy();
    $invoice = payFor($this, $this->owner, ['kind' => 'extend', 'subscription_id' => $plan->id, 'months' => 2]);

    $billing = app(OrgBillingService::class);
    expect($billing->review($invoice->id, $this->admin->id, true, null))->toBeTrue()
        ->and($billing->review($invoice->id, $this->admin->id, true, null))->toBeFalse();

    $this->actingAs($this->admin)->patch("/admin/org-invoices/{$invoice->id}", ['action' => 'approve'])->assertSessionHas('status', 'This invoice was already reviewed.');

    expect($plan->fresh()->ends_at->isSameDay($before->copy()->addMonths(2)))->toBeTrue();
});

it('adds seats pro-rated to the plan end, and enforces the seat count', function (): void {
    $plan = seatPlan($this->organization, ['seats' => 1, 'covers_profile_fee' => false, 'ends_at' => now()->addDays(15)]);
    [, $first] = seatDoctor();
    [, $second] = seatDoctor();
    $a = seatMember($this->organization, $first);
    $b = seatMember($this->organization, $second);

    $this->actingAs($this->owner)->patch("/org/doctors/{$a->id}/seat", ['subscription_id' => $plan->id])->assertSessionHasNoErrors();
    $this->actingAs($this->owner)->patch("/org/doctors/{$b->id}/seat", ['subscription_id' => $plan->id])->assertSessionHasErrors('subscription_id');

    $quote = $this->actingAs($this->owner)->getJson("/org/billing/quote?kind=add&subscription_id={$plan->id}&seats=1")->json('data');
    expect($quote['items'][0]['months'])->toBeLessThanOrEqual(0.5)->and($quote['total'])->toBeLessThanOrEqual(500.0);

    $invoice = payFor($this, $this->owner, ['kind' => 'add', 'subscription_id' => $plan->id, 'seats' => 1]);
    app(OrgBillingService::class)->review($invoice->id, $this->admin->id, true, null);

    expect($plan->fresh()->seats)->toBe(2)->and($plan->fresh()->ends_at->isSameDay(now()->addDays(15)))->toBeTrue();
    $this->actingAs($this->owner)->patch("/org/doctors/{$b->id}/seat", ['subscription_id' => $plan->id])->assertSessionHasNoErrors();
});

it('frees the seat and closes booking when the doctor leaves or the seat is taken back', function (): void {
    [$user, $doctor] = seatDoctor(['status' => DoctorStatus::Published, 'profile_paid_at' => now()]);
    $plan = seatPlan($this->organization);
    $membership = seatMember($this->organization, $doctor);

    $this->actingAs($this->owner)->patch("/org/doctors/{$membership->id}/seat", ['subscription_id' => $plan->id]);
    expect($doctor->fresh()->accepts_appointments)->toBeTrue();

    $this->actingAs($this->owner)->patch("/org/doctors/{$membership->id}/seat", ['subscription_id' => null])->assertSessionHasNoErrors();
    expect($doctor->fresh()->accepts_appointments)->toBeFalse()
        ->and(app(DoctorAccess::class)->has($doctor->fresh(), Feature::Prescriptions))->toBeFalse();

    $this->actingAs($this->owner)->patch("/org/doctors/{$membership->id}/seat", ['subscription_id' => $plan->id]);
    $this->actingAs($user)->delete("/dashboard/organizations/{$this->organization->id}")->assertRedirect();

    expect($membership->fresh()->subscription_id)->toBeNull()
        ->and($doctor->fresh()->accepts_appointments)->toBeFalse()
        ->and(app(DoctorAccess::class)->has($doctor->fresh(), Feature::Prescriptions))->toBeFalse();
});

it('stops counting seats while the organization is suspended', function (): void {
    [, $doctor] = seatDoctor(['status' => DoctorStatus::Published, 'profile_paid_at' => now(), 'accepts_appointments' => true]);
    seatMember($this->organization, $doctor, seatPlan($this->organization));
    expect(app(DoctorAccess::class)->has($doctor, Feature::Prescriptions))->toBeTrue();

    $this->actingAs($this->admin)->patch("/admin/organizations/{$this->organization->id}/status", ['status' => 'suspended']);

    expect(app(DoctorAccess::class)->has($doctor->fresh(), Feature::Prescriptions))->toBeFalse()
        ->and($doctor->fresh()->accepts_appointments)->toBeFalse();
});

it('texts owners and admins before a plan ends', function (): void {
    seatPlan($this->organization, ['ends_at' => now()->addDays(7)->setTime(12, 0)]);
    seatPlan($this->organization, ['ends_at' => now()->addDays(20)]);

    expect(app(OrgBillingService::class)->sendExpiryReminders())->toBe(1)
        ->and(SmsLog::query()->where('recipient', '01811000000')->value('body'))->toContain('end in 7 days');
});

it('limits billing and seats to the right roles and approved organizations', function (): void {
    $manager = User::factory()->role(UserRole::Organization)->create();
    OrganizationMember::query()->create(['organization_id' => $this->organization->id, 'user_id' => $manager->id, 'role' => OrgRole::Manager]);
    [, $doctor] = seatDoctor();
    $membership = seatMember($this->organization, $doctor);
    $plan = seatPlan($this->organization);

    $this->actingAs($manager)->get('/org/billing')->assertForbidden();
    $this->actingAs($manager)->patch("/org/doctors/{$membership->id}/seat", ['subscription_id' => $plan->id])->assertSessionHasNoErrors();

    $this->actingAs($this->owner)->get('/org/billing')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Org/Billing/Index')->has('subscriptions', 1)->where('canPay', true));

    // Another organization's plan cannot be assigned.
    $other = seatPlan(Organization::factory()->create());
    $this->actingAs($this->owner)->patch("/org/doctors/{$membership->id}/seat", ['subscription_id' => $other->id])->assertNotFound();

    $this->organization->update(['status' => 'pending']);
    $this->actingAs($this->owner)->post('/org/billing', ['kind' => 'new', 'feature' => 'appointments', 'seats' => 1, 'months' => 1, 'method' => 'bkash', 'transaction_ref' => 'TRX1234'])
        ->assertSessionHasErrors('transaction_ref');
});

it('prices by volume tier and lets admins change the tiers', function (): void {
    $this->actingAs($this->owner)->getJson('/org/billing/quote?kind=new&feature=appointments&seats=10&months=1')->assertJsonPath('data.items.0.unit', 450);

    $this->actingAs($this->admin)->put('/admin/org-pricing', ['tiers' => [
        'seat_appointments' => [['min_seats' => 1, 'price_per_seat' => 400], ['min_seats' => 5, 'price_per_seat' => 300]],
        'seat_prescriptions' => [['min_seats' => 1, 'price_per_seat' => 900]],
        'profile_fee_cover' => [['min_seats' => 1, 'price_per_seat' => 800]],
    ]])->assertSessionHasNoErrors();

    $this->actingAs($this->owner)->getJson('/org/billing/quote?kind=new&feature=appointments&seats=10&months=1')->assertJsonPath('data.items.0.unit', 300);

    $this->actingAs($this->admin)->put('/admin/org-pricing', ['tiers' => [
        'seat_appointments' => [['min_seats' => 5, 'price_per_seat' => 300]],
        'seat_prescriptions' => [['min_seats' => 1, 'price_per_seat' => 900]],
        'profile_fee_cover' => [['min_seats' => 1, 'price_per_seat' => 800]],
    ]])->assertSessionHasErrors('tiers.seat_appointments');
});

it('ignores seats while the b2b flag is off', function (): void {
    [, $doctor] = seatDoctor(['status' => DoctorStatus::Published, 'profile_paid_at' => now()]);
    seatMember($this->organization, $doctor, seatPlan($this->organization));
    config(['b2b.enabled' => false]);
    app(OrganizationDirectory::class)->forget($doctor->id);

    expect(app(DoctorAccess::class)->has($doctor, Feature::Prescriptions))->toBeFalse();
    $this->actingAs($this->admin)->get('/admin/org-invoices')->assertNotFound();
});

it('never lets a pharma company sell, assign or benefit from seats', function (): void {
    [, $doctor] = seatDoctor();
    $plan = seatPlan($this->organization);
    $membership = seatMember($this->organization, $doctor, $plan);

    expect(app(OrganizationDirectory::class)->seatFor($doctor->id, Feature::Prescriptions))->not->toBeNull();

    $this->organization->update(['type' => 'pharma']);
    app(OrganizationDirectory::class)->forget($doctor->id);

    expect(app(OrganizationDirectory::class)->seatFor($doctor->id, Feature::Prescriptions))->toBeNull()
        ->and(app(OrganizationDirectory::class)->coversProfileFee($doctor->id))->toBeNull()
        ->and(app(OrganizationDirectory::class)->doctorIdsWithActiveSeat(Feature::Prescriptions))->not->toContain($doctor->id);

    $this->actingAs($this->owner)->get('/org/billing')->assertNotFound();
    $this->actingAs($this->owner)->post('/org/billing', ['kind' => 'new', 'feature' => 'prescriptions', 'seats' => 1, 'months' => 1])->assertNotFound();
    $this->actingAs($this->owner)->patch("/org/doctors/{$membership->id}/seat", ['subscription_id' => $plan->id])->assertNotFound();
});
