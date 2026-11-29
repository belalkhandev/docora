<?php

declare(strict_types=1);

use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Billing\Enums\Feature;
use App\Modules\Billing\Enums\Stage;
use App\Modules\Billing\Models\DoctorInvoice;
use App\Modules\Billing\Services\DoctorAccess;
use App\Modules\Billing\Services\DoctorBillingService;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Enums\DoctorStatus;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Organizations\Enums\MembershipStatus;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationDoctor;
use App\Modules\Organizations\Models\OrganizationSubscription;
use Carbon\CarbonInterface;
use Inertia\Testing\AssertableInertia as Assert;

function trialDoctor(array $state = [], bool $complete = true): array
{
    test()->seed(CatalogSeeder::class);

    $user = User::factory()->create(['role' => UserRole::Doctor, 'email_verified_at' => now(), 'phone_verified_at' => now()]);
    $doctor = Doctor::factory()->unpaid()->create(['user_id' => $user->id, 'profile_photo_url' => 'https://example.com/p.jpg', ...$state]);

    if ($complete) {
        Chamber::factory()->create(['doctor_id' => $doctor->id]);
    }

    return [$user, $doctor];
}

function trialAdmin(): User
{
    return User::factory()->create(['role' => UserRole::Admin]);
}

function trialStatus(User $admin, Doctor $doctor, DoctorStatus $status): void
{
    test()->actingAs($admin)->patch("/admin/doctors/{$doctor->id}/status", ['status' => $status->value])->assertSessionHasNoErrors();
}

function trialAccess(): DoctorAccess
{
    return app(DoctorAccess::class);
}

function startTrial(User $user): void
{
    test()->actingAs($user)->post('/dashboard/billing/trial')->assertSessionHasNoErrors();
}

beforeEach(function (): void {
    $this->freezeSecond();
    config(['billing.trial_days' => 30, 'billing.grace_days' => 7]);
});

it('starts a pending free month for a completed profile and moves the doctor to review', function (): void {
    [$user, $doctor] = trialDoctor();

    $this->actingAs($user)->get('/dashboard/billing')->assertInertia(fn (Assert $page) => $page
        ->where('access.stage', 'payment')
        ->where('access.trial.eligible', true)
        ->where('access.trial.days', 30)
        ->where('access.trial.status', 'none'));

    startTrial($user);

    $doctor->refresh();
    expect($doctor->trial_requested_at)->not->toBeNull()
        ->and($doctor->trial_started_at)->toBeNull()
        ->and($doctor->trial_days)->toBe(30)
        ->and($doctor->profile_paid_at)->toBeNull()
        ->and($doctor->appointments_until)->toBeNull()
        ->and(trialAccess()->stage($doctor))->toBe(Stage::Review)
        ->and(DoctorInvoice::query()->count())->toBe(0);

    $this->actingAs($user)->get('/dashboard/billing')->assertInertia(fn (Assert $page) => $page
        ->where('access.stage', 'review')
        ->where('access.trial.eligible', false)
        ->where('access.trial.status', 'pending')
        ->where('access.trial.endsAt', null));

    $this->actingAs($user)->get('/dashboard/appointments')->assertRedirect('/dashboard/billing');
});

it('counts the thirty days from publication, not from the button press', function (): void {
    [$user, $doctor] = trialDoctor();
    $admin = trialAdmin();
    startTrial($user);

    $this->travel(20)->days();
    trialStatus($admin, $doctor, DoctorStatus::Published);

    $published = now();
    $doctor->refresh();

    expect($doctor->trial_started_at?->equalTo($published))->toBeTrue()
        ->and($doctor->appointments_until?->equalTo($published->copy()->addDays(30)))->toBeTrue()
        ->and($doctor->prescriptions_until?->equalTo($published->copy()->addDays(30)))->toBeTrue()
        ->and($doctor->accepts_appointments)->toBeTrue()
        ->and($doctor->profile_paid_at)->toBeNull()
        ->and(trialAccess()->stage($doctor))->toBe(Stage::Active);

    $this->actingAs($user)->get('/dashboard/billing')->assertInertia(fn (Assert $page) => $page
        ->where('access.stage', 'active')
        ->where('access.trial.status', 'running')
        ->where('access.trial.daysLeft', 30)
        ->where('access.trial.feeOwed', true));
});

it('starts the free month at once when the doctor is already published', function (): void {
    [$user, $doctor] = trialDoctor(['status' => DoctorStatus::Published]);

    startTrial($user);

    $doctor->refresh();
    expect($doctor->trial_started_at?->equalTo(now()))->toBeTrue()
        ->and($doctor->appointments_until?->equalTo(now()->addDays(30)))->toBeTrue()
        ->and($doctor->prescriptions_until?->equalTo(now()->addDays(30)))->toBeTrue()
        ->and($doctor->accepts_appointments)->toBeTrue()
        ->and(trialAccess()->stage($doctor))->toBe(Stage::Active);

    $this->actingAs($user)->get('/dashboard/appointments')->assertOk();
    $this->actingAs($user)->get('/dashboard/prescriptions')->assertOk();
});

it('keeps every feature open during the trial and through the grace days', function (): void {
    [$user, $doctor] = trialDoctor();
    startTrial($user);
    trialStatus(trialAdmin(), $doctor, DoctorStatus::Published);
    $start = now();
    $access = trialAccess();

    $this->actingAs($user)->get('/dashboard/appointments')->assertOk();
    $this->actingAs($user)->get('/dashboard/prescriptions')->assertOk();

    $this->travelTo($start->copy()->addDays(30)->addHour());
    $doctor->refresh();

    expect($access->trialStatus($doctor))->toBe('ended')
        ->and($access->featureState($doctor, Feature::Prescriptions)['state'])->toBe('grace')
        ->and($access->has($doctor, Feature::Appointments))->toBeTrue()
        ->and($access->has($doctor, Feature::Prescriptions))->toBeTrue()
        ->and($access->stage($doctor))->toBe(Stage::Active);

    $this->artisan('billing:expire')->assertSuccessful();
    expect($doctor->fresh()->accepts_appointments)->toBeTrue();

    $this->actingAs($user)->get('/dashboard/prescriptions')->assertOk();
});

it('returns to the payment stage and closes booking after the trial and the grace days', function (): void {
    [$user, $doctor] = trialDoctor();
    startTrial($user);
    trialStatus(trialAdmin(), $doctor, DoctorStatus::Published);

    $this->travelTo(now()->addDays(37)->addHour());
    $doctor->refresh();
    $access = trialAccess();

    expect($access->has($doctor, Feature::Appointments))->toBeFalse()
        ->and($access->has($doctor, Feature::Prescriptions))->toBeFalse()
        ->and($access->stage($doctor))->toBe(Stage::Payment)
        ->and($doctor->profile_paid_at)->toBeNull();

    $this->artisan('billing:expire')->assertSuccessful();
    expect($doctor->fresh()->accepts_appointments)->toBeFalse();

    $this->actingAs($user)->get('/dashboard/appointments')->assertRedirect('/dashboard/billing');
    $this->actingAs($user)->get('/dashboard/billing')->assertInertia(fn (Assert $page) => $page
        ->where('access.stage', 'payment')
        ->where('access.trial.status', 'ended')
        ->where('access.trial.eligible', false)
        ->where('access.trial.feeOwed', true));
});

it('rejects a second start', function (): void {
    [$user, $doctor] = trialDoctor();
    startTrial($user);
    $requested = $doctor->fresh()->trial_requested_at;

    $this->travel(2)->days();
    $this->actingAs($user)->post('/dashboard/billing/trial')->assertSessionHasErrors('trial');

    expect($doctor->fresh()->trial_requested_at?->equalTo($requested))->toBeTrue();
});

it('never restarts or extends the free month when the doctor is unpublished and published again', function (): void {
    [$user, $doctor] = trialDoctor();
    $admin = trialAdmin();
    startTrial($user);
    trialStatus($admin, $doctor, DoctorStatus::Published);
    $first = $doctor->fresh();

    $this->travel(10)->days();
    trialStatus($admin, $doctor, DoctorStatus::Suspended);
    $this->travel(3)->days();
    trialStatus($admin, $doctor, DoctorStatus::Published);
    trialStatus($admin, $doctor, DoctorStatus::Draft);
    trialStatus($admin, $doctor, DoctorStatus::Published);

    $again = $doctor->fresh();
    expect($again->trial_started_at?->equalTo($first->trial_started_at))->toBeTrue()
        ->and($again->appointments_until?->equalTo($first->appointments_until))->toBeTrue()
        ->and($again->prescriptions_until?->equalTo($first->prescriptions_until))->toBeTrue();

    $this->actingAs($user)->post('/dashboard/billing/trial')->assertSessionHasErrors('trial');
});

it('rejects the start while the profile is incomplete', function (): void {
    [$user, $doctor] = trialDoctor(['bio' => null], complete: false);

    $this->actingAs($user)->postJson('/dashboard/billing/trial')->assertUnprocessable()->assertJsonValidationErrors('trial');

    expect($doctor->fresh()->trial_requested_at)->toBeNull();
});

it('does not offer the free month to doctors who paid, have an invoice, own a plan or hold a seat', function (): void {
    $this->seed(CatalogSeeder::class);
    config(['b2b.enabled' => true]);
    $access = trialAccess();

    $make = function (array $state = []): Doctor {
        $user = User::factory()->create(['role' => UserRole::Doctor, 'email_verified_at' => now(), 'phone_verified_at' => now()]);
        $doctor = Doctor::factory()->unpaid()->create(['user_id' => $user->id, 'profile_photo_url' => 'https://example.com/p.jpg', ...$state]);
        Chamber::factory()->create(['doctor_id' => $doctor->id]);

        return $doctor;
    };
    $invoice = fn (Doctor $doctor, string $status) => DoctorInvoice::query()->create([
        'doctor_id' => $doctor->id, 'number' => 'T'.$doctor->id.$status, 'kind' => 'onboarding', 'status' => $status, 'items' => [],
        'total' => 1000, 'method' => 'bkash', 'transaction_ref' => 'TX1234',
    ]);

    $fresh = $make();
    expect($access->trial($fresh)['eligible'])->toBeTrue();

    $rejected = $make();
    $invoice($rejected, 'rejected');
    expect($access->trial($rejected)['eligible'])->toBeTrue();

    $paid = $make(['profile_paid_at' => now()]);
    $withPaidInvoice = $make();
    $invoice($withPaidInvoice, 'paid');
    $withPendingInvoice = $make();
    $invoice($withPendingInvoice, 'pending');
    $ownAppointments = $make(['appointments_until' => now()->addDays(5)]);
    $ownPrescriptions = $make(['prescriptions_until' => now()->addDays(5)]);

    $owner = User::factory()->role(UserRole::Organization)->create(['phone' => '01811000000']);
    $organization = Organization::factory()->withOwner($owner)->create();
    $seated = $make();
    OrganizationDoctor::query()->create([
        'organization_id' => $organization->id, 'doctor_id' => $seated->id, 'status' => MembershipStatus::Active, 'joined_at' => now(),
        'subscription_id' => OrganizationSubscription::query()->create([
            'organization_id' => $organization->id, 'feature' => 'prescriptions', 'seats' => 2, 'covers_profile_fee' => true,
            'starts_at' => now(), 'ends_at' => now()->addMonths(3),
        ])->id,
    ]);

    foreach ([$paid, $withPaidInvoice, $withPendingInvoice, $ownAppointments, $ownPrescriptions, $seated] as $doctor) {
        expect($access->trial($doctor->fresh())['eligible'])->toBeFalse();
        $this->actingAs($doctor->user)->post('/dashboard/billing/trial')->assertSessionHasErrors('trial');
        expect($doctor->fresh()->trial_requested_at)->toBeNull();
    }
});

it('hides the offer when the length is zero but keeps a running trial and a pending one working', function (): void {
    [$runningUser, $running] = trialDoctor(['status' => DoctorStatus::Published]);
    [$pendingUser, $pending] = trialDoctor();
    [$newUser, $new] = trialDoctor();
    startTrial($runningUser);
    startTrial($pendingUser);

    config(['billing.trial_days' => 0]);
    $access = trialAccess();

    expect($access->trial($new)['eligible'])->toBeFalse()
        ->and($access->trial($running->fresh()))->toMatchArray(['eligible' => false, 'days' => 30, 'status' => 'running']);
    $this->actingAs($newUser)->post('/dashboard/billing/trial')->assertSessionHasErrors('trial');
    $this->actingAs($newUser)->get('/dashboard/billing')->assertInertia(fn (Assert $page) => $page
        ->where('access.trial.eligible', false)
        ->where('access.trial.status', 'none'));

    $this->actingAs($runningUser)->get('/dashboard/appointments')->assertOk();

    trialStatus(trialAdmin(), $pending, DoctorStatus::Published);
    expect($pending->fresh()->appointments_until?->equalTo(now()->addDays(30)))->toBeTrue();
});

it('adds paid months after the trial end and includes the profile fee when paying during the trial', function (): void {
    [$user, $doctor] = trialDoctor();
    $admin = trialAdmin();
    startTrial($user);
    trialStatus($admin, $doctor, DoctorStatus::Published);
    $end = now()->addDays(30);

    $this->travel(10)->days();
    $quote = app(DoctorBillingService::class)->quote($doctor->fresh(), ['prescriptions'], 2);
    expect(array_column($quote, 'key'))->toBe(['profile', 'prescriptions']);

    $this->actingAs($user)->post('/dashboard/billing', [
        'features' => ['prescriptions'], 'months' => 2, 'method' => 'bkash', 'transaction_ref' => 'TRIAL1',
    ])->assertSessionHasNoErrors();

    $invoice = DoctorInvoice::query()->firstOrFail();
    expect($invoice->kind)->toBe('onboarding')->and($invoice->total)->toBe(1000.0 + 1000 * 2);

    app(DoctorBillingService::class)->review($invoice->id, $admin->id, true, null);

    $doctor->refresh();
    expect($doctor->profile_paid_at)->not->toBeNull()
        ->and($doctor->trial_started_at)->not->toBeNull()
        ->and($doctor->prescriptions_until?->equalTo($end->copy()->addMonths(2)))->toBeTrue()
        ->and($doctor->appointments_until?->equalTo($end->copy()->addMonths(2)))->toBeTrue()
        ->and(trialAccess()->trial($doctor)['feeOwed'])->toBeFalse();

    $this->travelTo($end->copy()->addDays(20));
    expect(trialAccess()->stage($doctor->fresh()))->toBe(Stage::Active)
        ->and(trialAccess()->has($doctor->fresh(), Feature::Prescriptions))->toBeTrue();
});

it('keeps access open while a payment waits for review during the trial and during the grace days', function (): void {
    [$user, $doctor] = trialDoctor();
    startTrial($user);
    trialStatus(trialAdmin(), $doctor, DoctorStatus::Published);

    $this->travel(5)->days();
    $this->actingAs($user)->post('/dashboard/billing', [
        'features' => ['appointments'], 'months' => 1, 'method' => 'nagad', 'transaction_ref' => 'WAIT1',
    ])->assertSessionHasNoErrors();

    expect(trialAccess()->pendingInvoice($doctor->fresh()))->not->toBeNull()
        ->and(trialAccess()->stage($doctor->fresh()))->toBe(Stage::Active);
    $this->actingAs($user)->get('/dashboard/appointments')->assertOk();
    $this->actingAs($user)->get('/dashboard/prescriptions')->assertOk();

    $this->travelTo(now()->addDays(25)->addHour());
    $fresh = $doctor->fresh();

    expect(trialAccess()->trialStatus($fresh))->toBe('ended')
        ->and(trialAccess()->stage($fresh))->toBe(Stage::Active)
        ->and(trialAccess()->has($fresh, Feature::Appointments))->toBeTrue();
    $this->actingAs($user)->get('/dashboard/appointments')->assertOk();
});

it('adds the trial after months that were paid before publication', function (): void {
    [$user, $doctor] = trialDoctor();
    $admin = trialAdmin();
    startTrial($user);

    $this->actingAs($user)->post('/dashboard/billing', [
        'features' => ['appointments'], 'months' => 1, 'method' => 'bkash', 'transaction_ref' => 'EARLY99',
    ])->assertSessionHasNoErrors();
    app(DoctorBillingService::class)->review(DoctorInvoice::query()->firstOrFail()->id, $admin->id, true, null);

    $paidUntil = $doctor->fresh()->appointments_until;
    expect($paidUntil)->toBeInstanceOf(CarbonInterface::class);

    $this->travel(3)->days();
    trialStatus($admin, $doctor, DoctorStatus::Published);

    expect($doctor->fresh()->appointments_until?->equalTo($paidUntil->copy()->addDays(30)))->toBeTrue();
});

it('lets a recheck keep a doctor on a running trial open and close one after the grace days', function (): void {
    [$user, $doctor] = trialDoctor();
    startTrial($user);
    trialStatus(trialAdmin(), $doctor, DoctorStatus::Published);

    app(DoctorBillingService::class)->recheck($doctor->id);
    expect($doctor->fresh()->accepts_appointments)->toBeTrue();

    $this->travelTo(now()->addDays(38));
    app(DoctorBillingService::class)->recheck($doctor->id);
    expect($doctor->fresh()->accepts_appointments)->toBeFalse();
});

it('states the free first month on the public join page only while the length is above zero', function (): void {
    $this->withUnencryptedCookie('locale', 'en')->get('/join-as-doctor')
        ->assertOk()
        ->assertSee('Your first month is free')
        ->assertSee('free for 30 days')
        ->assertDontSee(':days');

    config(['billing.trial_days' => 14]);
    $this->withUnencryptedCookie('locale', 'en')->get('/join-as-doctor')->assertSee('free for 14 days');

    $this->withUnencryptedCookie('locale', 'bn')->get('/join-as-doctor')->assertSee('প্রথম মাস ফ্রি')->assertSee('১৪ দিন')->assertDontSee(':days');

    config(['billing.trial_days' => 0]);
    $this->withUnencryptedCookie('locale', 'en')->get('/join-as-doctor')->assertDontSee('Your first month is free');
    $this->withUnencryptedCookie('locale', 'bn')->get('/join-as-doctor')->assertDontSee('প্রথম মাস ফ্রি');
});
