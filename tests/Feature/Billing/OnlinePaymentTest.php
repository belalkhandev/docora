<?php

use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Billing\Enums\OnlinePaymentStatus;
use App\Modules\Billing\Models\DoctorInvoice;
use App\Modules\Billing\Models\OnlinePayment;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationInvoice;
use App\Modules\Organizations\Models\OrganizationSubscription;
use App\Modules\Sms\Models\SmsPurchase;
use App\Modules\Sms\Models\SmsWallet;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

beforeEach(function (): void {
    Http::preventStrayRequests();
    // A running Vite dev server makes Inertia ask it for server rendering, which is a stray request here.
    config(['inertia.ssr.enabled' => false, 'billing.eps' => [
        'url' => 'https://eps.test/v1', 'username' => 'shop@example.com', 'password' => 'secret', 'hash_key' => 'key',
        'merchant_id' => 'merchant', 'store_id' => 'store', 'check_hours' => 72,
    ]]);

    $this->seed(CatalogSeeder::class);
    $this->user = User::factory()->create(['role' => UserRole::Doctor, 'email_verified_at' => now(), 'phone_verified_at' => now()]);
});

function fakeEps(string $status = 'Cancel', ?string $amount = null, string $page = 'https://sandboxpg.eps.com.bd/PG?data=1'): void
{
    Http::fake([
        'eps.test/v1/Auth/GetToken' => Http::response(['token' => 'token', 'errorMessage' => null]),
        'eps.test/v1/EPSEngine/InitializeEPS' => Http::response(['TransactionId' => '1', 'RedirectURL' => $page, 'ErrorMessage' => '']),
        'eps.test/v1/EPSEngine/CheckMerchantTransactionStatus*' => fn (Request $request) => Http::response([
            'MerchantTransactionId' => $request['merchantTransactionId'],
            'EPSTransactionId' => 'EPS123',
            'Status' => $status,
            'TotalAmount' => $amount ?? number_format(OnlinePayment::query()->where('reference', $request['merchantTransactionId'])->firstOrFail()->amount, 2, '.', ''),
        ]),
    ]);
}

function renewingDoctor(User $user): Doctor
{
    return Doctor::factory()->create(['user_id' => $user->id, 'appointments_until' => now()->addDays(5)]);
}

function openPayment(Doctor $doctor, array $state = []): OnlinePayment
{
    $payment = OnlinePayment::query()->create([
        'doctor_id' => $doctor->id,
        'reference' => '20261224120000'.random_int(100000, 999999),
        'items' => [['key' => 'appointments', 'label' => 'Appointments', 'months' => 2, 'amount' => 1000]],
        'amount' => 1000,
    ]);
    $payment->forceFill($state)->save();

    return $payment->refresh();
}

/** @return array{0: User, 1: Organization} */
function payingClinic(): array
{
    $owner = User::factory()->role(UserRole::Organization)->create();

    return [$owner, Organization::factory()->withOwner($owner)->create(['type' => 'clinic'])];
}

function clinicPlan(Organization $organization, array $attributes = []): OrganizationSubscription
{
    return OrganizationSubscription::query()->create(['organization_id' => $organization->id, 'feature' => 'appointments', 'seats' => 2, 'starts_at' => now(), 'ends_at' => now()->addMonth(), ...$attributes]);
}

it('offers EPS only when its credentials are filled in', function (): void {
    renewingDoctor($this->user);

    $this->actingAs($this->user)->get('/dashboard/billing')->assertInertia(fn ($page) => $page->where('methods.0', 'eps'));

    config(['billing.eps.hash_key' => '']);

    $this->actingAs($this->user)->get('/dashboard/billing')->assertInertia(fn ($page) => $page->where('methods', ['bkash', 'nagad', 'bank']));
    $this->actingAs($this->user)->postJson('/dashboard/billing/online', ['features' => ['appointments'], 'months' => 1])->assertNotFound();
});

it('opens a signed EPS payment for the price worked out on the server and makes no invoice yet', function (): void {
    $chamber = Chamber::factory()->create(['doctor_id' => renewingDoctor($this->user)->id]);
    fakeEps();

    $this->actingAs($this->user)
        ->postJson('/dashboard/billing/online', ['features' => ['appointments'], 'months' => 2, 'amount' => 1])
        ->assertOk()
        ->assertJson(['redirect_url' => 'https://sandboxpg.eps.com.bd/PG?data=1']);

    $payment = OnlinePayment::query()->firstOrFail();

    expect($payment->amount)->toBe(1000.0)
        ->and($payment->status)->toBe(OnlinePaymentStatus::Open)
        ->and(DoctorInvoice::query()->count())->toBe(0);

    Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), 'InitializeEPS')
        && $request->hasHeader('x-hash', base64_encode(hash_hmac('sha512', $payment->reference, 'key', true)))
        && $request->hasHeader('Authorization', 'Bearer token')
        && $request['totalAmount'] == 1000
        && $request['transactionTypeId'] === 1
        && $request['customerCity'] === $chamber->area->city->name
        && $request['customerPhone'] === $this->user->phone
        && $request['successUrl'] === route('payments.eps.return', $payment->reference));
});

it('refuses to send a doctor to a page outside EPS', function (): void {
    renewingDoctor($this->user);
    fakeEps(page: 'https://eps.com.bd.evil.test/PG');

    $this->actingAs($this->user)->postJson('/dashboard/billing/online', ['features' => ['appointments'], 'months' => 1])
        ->assertUnprocessable()->assertJsonValidationErrors('method');

    expect(OnlinePayment::query()->firstOrFail()->status)->toBe(OnlinePaymentStatus::Expired);
});

it('shows a clear message when EPS cannot be reached', function (): void {
    renewingDoctor($this->user);
    Http::fake(['eps.test/*' => Http::response('down', 503)]);

    $this->actingAs($this->user)->postJson('/dashboard/billing/online', ['features' => ['appointments'], 'months' => 1])
        ->assertUnprocessable()->assertJsonValidationErrors('method');
});

it('keeps the renewal window for online payments', function (): void {
    renewingDoctor($this->user)->update(['appointments_until' => now()->addDays(20)]);

    $this->actingAs($this->user)->postJson('/dashboard/billing/online', ['features' => ['appointments'], 'months' => 1])
        ->assertUnprocessable()->assertJsonValidationErrors('features');

    expect(OnlinePayment::query()->count())->toBe(0);
});

it('makes a paid invoice and extends the plan once EPS confirms, however often the link is opened', function (): void {
    $doctor = renewingDoctor($this->user);
    $payment = openPayment($doctor);
    fakeEps('Success');

    $this->actingAs($this->user);

    foreach (range(1, 3) as $visit) {
        $this->get("/payments/eps/return/{$payment->reference}?Status=Success")
            ->assertRedirect('/dashboard/billing')->assertSessionHas('payment_notice', 'paid');
    }

    $invoice = DoctorInvoice::query()->sole();

    expect($invoice->status->value)->toBe('paid')
        ->and($invoice->method)->toBe('eps')
        ->and($invoice->transaction_ref)->toBe('EPS123')
        ->and($invoice->total)->toBe(1000.0)
        ->and($payment->refresh()->doctor_invoice_id)->toBe($invoice->id)
        ->and((int) round(now()->addDays(5)->addMonths(2)->diffInMinutes($doctor->refresh()->appointments_until)))->toBe(0);
});

it('does not believe a return link that claims success', function (): void {
    $doctor = renewingDoctor($this->user);
    $payment = openPayment($doctor);
    fakeEps('Cancel');

    $this->actingAs($this->user)->get("/payments/eps/return/{$payment->reference}?Status=Success")->assertSessionHas('payment_notice', 'checking');

    expect(DoctorInvoice::query()->count())->toBe(0)->and($payment->refresh()->status)->toBe(OnlinePaymentStatus::Open);
});

it('lets a doctor pay another way after leaving the EPS page', function (): void {
    $payment = openPayment(renewingDoctor($this->user));
    fakeEps('Cancel');

    $this->actingAs($this->user)->get("/payments/eps/return/{$payment->reference}?Status=Cancel")->assertSessionHas('payment_notice', 'unpaid');
    $this->actingAs($this->user)->post('/dashboard/billing', ['features' => ['appointments'], 'months' => 1, 'method' => 'bkash', 'transaction_ref' => 'TX12345'])
        ->assertSessionHasNoErrors();

    expect(DoctorInvoice::query()->sole()->method)->toBe('bkash');
});

it('leaves a different amount for the team instead of opening the plan', function (): void {
    $doctor = renewingDoctor($this->user);
    $until = $doctor->refresh()->appointments_until;
    $payment = openPayment($doctor);
    fakeEps('Success', '10.00');

    $this->actingAs($this->user)->get("/payments/eps/return/{$payment->reference}")->assertSessionHas('payment_notice', 'review');

    $invoice = DoctorInvoice::query()->sole();

    expect($invoice->status->value)->toBe('pending')
        ->and($invoice->note)->toContain('10 taka')
        ->and($doctor->refresh()->appointments_until->equalTo($until))->toBeTrue();
});

it('sends a new doctor to profile review after paying online', function (): void {
    $doctor = Doctor::factory()->unpaid()->create(['user_id' => $this->user->id, 'profile_photo_url' => 'https://example.com/p.jpg']);
    Chamber::factory()->create(['doctor_id' => $doctor->id]);
    fakeEps('Success');

    $this->actingAs($this->user)->postJson('/dashboard/billing/online', ['features' => ['appointments'], 'months' => 1])->assertOk();
    $this->get('/payments/eps/return/'.OnlinePayment::query()->sole()->reference);

    expect(DoctorInvoice::query()->sole()->kind)->toBe('onboarding')->and($doctor->refresh()->profile_paid_at)->not->toBeNull();
    $this->get('/dashboard/billing')->assertInertia(fn ($page) => $page->where('access.stage', 'review'));
});

it('settles a payment whose customer never came back', function (): void {
    $payment = openPayment(renewingDoctor($this->user), ['created_at' => now()->subMinutes(10)]);
    fakeEps('Success');

    $this->artisan('billing:check-online-payments')->assertSuccessful();

    expect($payment->refresh()->status)->toBe(OnlinePaymentStatus::Paid)->and(DoctorInvoice::query()->count())->toBe(1);
});

it('gives up on an unpaid payment only after three days', function (): void {
    $doctor = renewingDoctor($this->user);
    $recent = openPayment($doctor, ['created_at' => now()->subHours(71)]);
    $old = openPayment($doctor, ['created_at' => now()->subHours(73)]);
    fakeEps('Cancel');

    $this->artisan('billing:check-online-payments')->assertSuccessful();

    expect($recent->refresh()->status)->toBe(OnlinePaymentStatus::Open)->and($old->refresh()->status)->toBe(OnlinePaymentStatus::Expired);
});

it('shows the phone and email in the website footer, without the address or payment icons', function (): void {
    $this->get('/')->assertOk()
        ->assertSee('href="tel:01821112886"', false)
        ->assertSee('support@docora.com.bd')
        ->assertDontSee('images/eps/', false)
        ->assertDontSee('Sirajganj Sadar, Sirajganj');
});

it('opens the seats a clinic paid for online without an admin, however often the link is opened', function (): void {
    [$owner, $clinic] = payingClinic();
    fakeEps('Success');

    $this->actingAs($owner)
        ->postJson('/org/billing/online', ['kind' => 'new', 'feature' => 'prescriptions', 'seats' => 2, 'months' => 3, 'total' => 1])
        ->assertOk()->assertJson(['redirect_url' => 'https://sandboxpg.eps.com.bd/PG?data=1']);

    $payment = OnlinePayment::query()->sole();
    expect($payment->amount)->toBe(6000.0)->and(OrganizationInvoice::query()->count())->toBe(0);

    foreach (range(1, 2) as $visit) {
        $this->get("/payments/eps/return/{$payment->reference}")->assertRedirect('/org/billing')->assertSessionHas('payment_notice', 'paid');
    }

    $invoice = OrganizationInvoice::query()->sole();
    $plan = OrganizationSubscription::query()->sole();

    expect($invoice->status->value)->toBe('paid')
        ->and($invoice->method)->toBe('eps')
        ->and($invoice->submitted_by)->toBe($owner->id)
        ->and($payment->refresh()->organization_invoice_id)->toBe($invoice->id)
        ->and($plan->organization_id)->toBe($clinic->id)
        ->and($plan->seats)->toBe(2)
        ->and($plan->ends_at->isSameDay(now()->addMonths(3)))->toBeTrue();
});

it('adds seats to the running plan a clinic chose, and leaves them for the team if it ended first', function (): void {
    [$owner, $clinic] = payingClinic();
    $plan = clinicPlan($clinic);
    fakeEps('Success');

    $this->actingAs($owner)->postJson('/org/billing/online', ['kind' => 'add', 'subscription_id' => $plan->id, 'seats' => 3])->assertOk();
    $late = OnlinePayment::query()->sole()->replicate()->fill(['reference' => '20261224120000999999']);
    $late->save();

    $this->get('/payments/eps/return/'.OnlinePayment::query()->oldest('id')->first()->reference)->assertSessionHas('payment_notice', 'paid');
    expect($plan->refresh()->seats)->toBe(5);

    $plan->update(['ends_at' => now()->subYear()]);
    $this->get("/payments/eps/return/{$late->reference}");

    $invoice = OrganizationInvoice::query()->latest('id')->first();
    expect($plan->refresh()->seats)->toBe(5)
        ->and($invoice->status->value)->toBe('pending')
        ->and($invoice->note)->toContain('has ended');
});

it('keeps a clinic from paying online for another clinic\'s plan or while a payment is being checked', function (): void {
    [$owner, $clinic] = payingClinic();
    $other = clinicPlan(payingClinic()[1]);

    $this->actingAs($owner)->postJson('/org/billing/online', ['kind' => 'extend', 'subscription_id' => $other->id, 'months' => 1])
        ->assertUnprocessable()->assertJsonValidationErrors('subscription_id');

    $this->post('/org/billing', ['kind' => 'new', 'feature' => 'appointments', 'seats' => 1, 'months' => 1, 'method' => 'bkash', 'transaction_ref' => 'TX12345'])->assertSessionHasNoErrors();
    $this->postJson('/org/billing/online', ['kind' => 'new', 'feature' => 'appointments', 'seats' => 1, 'months' => 1])
        ->assertUnprocessable()->assertJsonValidationErrors('transaction_ref');

    expect(OnlinePayment::query()->count())->toBe(0);
});

it('offers a clinic only the payment methods that are set up', function (): void {
    [$owner] = payingClinic();
    config(['billing.accounts' => ['bkash' => '', 'nagad' => '01711111111', 'bank' => 'XXXX XXXX XXXX']]);

    $this->actingAs($owner)->get('/org/billing')->assertInertia(fn ($page) => $page->where('methods', ['eps', 'nagad']));

    config(['billing.eps.hash_key' => '']);

    $this->get('/org/billing')->assertInertia(fn ($page) => $page->where('methods', ['nagad']));
    $this->postJson('/org/billing/online', ['kind' => 'new', 'feature' => 'appointments', 'seats' => 1, 'months' => 1])->assertNotFound();
});

it('adds SMS credit once to whoever paid for it', function (string $panel): void {
    if ($panel === 'org') {
        [$user, $clinic] = payingClinic();
        $owner = ['organization_id' => $clinic->id];
    } else {
        $user = $this->user;
        $owner = ['doctor_id' => renewingDoctor($user)->id];
    }

    fakeEps('Success');

    $this->actingAs($user)->postJson("/{$panel}/sms/buy/online", ['amount' => 1])->assertJsonValidationErrors('amount');
    $this->postJson("/{$panel}/sms/buy/online", ['amount' => 500])->assertOk();

    foreach (range(1, 2) as $visit) {
        $this->get('/payments/eps/return/'.OnlinePayment::query()->sole()->reference)->assertRedirect("/{$panel}/sms/buy")->assertSessionHas('payment_notice', 'paid');
    }

    expect((float) SmsWallet::query()->where($owner)->sole()->balance)->toBe(500.0)
        ->and(SmsPurchase::query()->where($owner)->sole()->status)->toBe('approved');
})->with(['clinic' => 'org', 'doctor' => 'dashboard']);

it('adds no SMS credit when the amount is different', function (): void {
    [$user, $clinic] = payingClinic();
    fakeEps('Success', '10.00');

    $this->actingAs($user)->postJson('/org/sms/buy/online', ['amount' => 500])->assertOk();
    $this->get('/payments/eps/return/'.OnlinePayment::query()->sole()->reference)->assertSessionHas('payment_notice', 'review');

    expect(SmsPurchase::query()->sole()->status)->toBe('pending')
        ->and((float) SmsWallet::query()->where('organization_id', $clinic->id)->value('balance'))->toBe(0.0);
});
