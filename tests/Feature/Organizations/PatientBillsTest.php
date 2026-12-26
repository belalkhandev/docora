<?php

use App\Modules\Appointments\Models\Appointment;
use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Organizations\Enums\MembershipStatus;
use App\Modules\Organizations\Enums\OrgRole;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationDoctor;
use App\Modules\Organizations\Models\OrganizationMember;
use App\Modules\Organizations\Models\PatientBill;
use App\Modules\Organizations\Models\PatientBillPayment;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->seed(CatalogSeeder::class);
    $this->owner = User::factory()->role(UserRole::Organization)->create();
    $this->organization = Organization::factory()->withOwner($this->owner)->create(['type' => 'hospital', 'name' => 'Alpha Hospital']);
    $this->doctor = Doctor::factory()->create(['user_id' => User::factory()->create()->id]);
    $this->shared = Chamber::factory()->create(['doctor_id' => $this->doctor->id, 'fee' => 800]);
    $this->private = Chamber::factory()->create(['doctor_id' => $this->doctor->id]);
    OrganizationDoctor::query()->create([
        'organization_id' => $this->organization->id, 'doctor_id' => $this->doctor->id, 'status' => MembershipStatus::Active, 'joined_at' => now(),
        'appointments_enabled' => true, 'appointment_chambers' => [$this->shared->id],
    ]);
    $this->actingAs($this->owner);
});

function billInput(array $overrides = []): array
{
    return ['request_key' => (string) Str::uuid(), 'patient_name' => 'Rahela Khatun', 'items' => [['kind' => 'other', 'name' => 'Dressing', 'quantity' => 2, 'unit_price' => 250]], ...$overrides];
}

function moneyInput(float $amount, array $overrides = []): array
{
    return ['request_key' => (string) Str::uuid(), 'amount' => $amount, 'method' => 'cash', ...$overrides];
}

function billStaff(Organization $organization, OrgRole $role = OrgRole::Reception, string $name = 'Front Desk'): User
{
    $user = User::factory()->role(UserRole::Organization)->create(['name' => $name]);
    OrganizationMember::query()->create(['organization_id' => $organization->id, 'user_id' => $user->id, 'role' => $role]);

    return $user;
}

it('bills an appointment with the chamber fee and part payment', function (): void {
    $appointment = Appointment::factory()->create(['doctor_id' => $this->doctor->id, 'chamber_id' => $this->shared->id, 'date' => today(), 'visit_type' => 'new', 'patient_age' => 40]);
    $this->actingAs(billStaff($this->organization));

    $this->get("/org/bills/new?appointment={$appointment->id}")->assertInertia(fn (Assert $page) => $page
        ->component('Org/Bills/New')->where('appointment.fee', 800)->where('appointment.patient_age', '40 years')->where('canDiscount', false));

    $id = $this->postJson('/org/bills', billInput([
        'appointment_id' => $appointment->id,
        'items' => [['kind' => 'consultation', 'name' => "Doctor's fee", 'quantity' => 1, 'unit_price' => 800], ['kind' => 'other', 'name' => 'ECG', 'quantity' => 2, 'unit_price' => 150.25]],
        'pay_amount' => 500, 'pay_method' => 'bkash', 'pay_reference' => 'TRX1',
    ]))->assertCreated()->json('id');

    $this->get("/org/bills/{$id}")->assertInertia(fn (Assert $page) => $page
        ->component('Org/Bills/Show')
        ->where('bill.number', 'B-00001')->where('bill.doctor_name', $this->doctor->fullName())
        ->where('bill.total', 1100.5)->where('bill.due', 600.5)->where('bill.state', 'due')
        ->where('bill.payments.0.method', 'bKash')->where('bill.payments.0.by', 'Front Desk'));
    $this->get('/org/appointments')->assertInertia(fn (Assert $page) => $page->where('bills.0.id', $id)->where('bills.0.due', 600.5));
});

it('suggests no fee for a report visit', function (): void {
    $appointment = Appointment::factory()->create(['doctor_id' => $this->doctor->id, 'chamber_id' => $this->shared->id, 'date' => today(), 'visit_type' => 'report']);

    $this->get("/org/bills/new?appointment={$appointment->id}")->assertInertia(fn (Assert $page) => $page->where('appointment.fee', null));
});

it('takes the doctor\'s fee of an appointment once, unless that bill is cancelled', function (): void {
    $appointment = Appointment::factory()->create(['doctor_id' => $this->doctor->id, 'chamber_id' => $this->shared->id, 'date' => today()]);
    $fee = fn (): array => billInput(['appointment_id' => $appointment->id, 'items' => [['kind' => 'consultation', 'name' => "Doctor's fee", 'quantity' => 1, 'unit_price' => 800]]]);
    $first = $this->postJson('/org/bills', $fee())->assertCreated()->json('id');

    $this->postJson('/org/bills', $fee())->assertJsonValidationErrors(['items' => 'already on bill B-00001']);
    $this->postJson("/org/bills/{$first}/cancel", ['reason' => 'Wrong patient'])->assertSessionHasNoErrors();
    $this->postJson('/org/bills', $fee())->assertCreated();
});

it('records a repeated request once', function (): void {
    $input = billInput(['pay_amount' => 100, 'pay_method' => 'cash']);
    $first = $this->postJson('/org/bills', $input)->json('id');
    $payment = moneyInput(150);

    $this->postJson('/org/bills', $input)->assertCreated()->assertJson(['id' => $first]);
    $this->post("/org/bills/{$first}/payments", $payment)->assertSessionHasNoErrors();
    $this->post("/org/bills/{$first}/payments", $payment)->assertSessionHasNoErrors();

    expect(PatientBill::query()->count())->toBe(1)
        ->and(PatientBill::query()->sole()->paid)->toBe(250.0)
        ->and(PatientBillPayment::query()->count())->toBe(2);
});

it('takes no more than what is due', function (): void {
    $this->postJson('/org/bills', billInput(['pay_amount' => 501]))->assertJsonValidationErrors(['pay_amount' => 'Only 500 taka is still due.']);
    expect(PatientBill::query()->count())->toBe(0);

    $id = $this->postJson('/org/bills', billInput(['pay_amount' => 450]))->json('id');
    $this->postJson("/org/bills/{$id}/payments", moneyInput(50.01))->assertJsonValidationErrors(['amount' => 'Only 50 taka is still due.']);
    $this->post("/org/bills/{$id}/payments", moneyInput(50))->assertSessionHasNoErrors();
    expect(PatientBill::query()->sole()->state())->toBe('paid');
});

it('refunds only money it holds and cancels only after that', function (): void {
    $id = $this->postJson('/org/bills', billInput(['pay_amount' => 500]))->json('id');

    $this->postJson("/org/bills/{$id}/cancel", ['reason' => 'Mistake'])->assertJsonValidationErrors(['reason' => 'Refund the 500 taka']);
    $this->postJson("/org/bills/{$id}/refunds", moneyInput(501, ['reason' => 'Not done']))->assertJsonValidationErrors(['amount' => 'You can refund up to 500 taka.']);
    $this->post("/org/bills/{$id}/refunds", moneyInput(200, ['reason' => 'Not done']))->assertSessionHasNoErrors();

    $bill = PatientBill::query()->sole();
    expect($bill->held())->toBe(300.0)->and($bill->due())->toBe(0.0);

    $this->post("/org/bills/{$id}/refunds", moneyInput(300, ['reason' => 'Not done']))->assertSessionHasNoErrors();
    $this->post("/org/bills/{$id}/cancel", ['reason' => 'Mistake'])->assertSessionHasNoErrors();
    $this->postJson("/org/bills/{$id}/payments", moneyInput(1))->assertJsonValidationErrors(['amount' => 'This bill is cancelled.']);
    expect($bill->refresh()->state())->toBe('cancelled');
});

it('gives a discount up to what is due', function (): void {
    $id = $this->postJson('/org/bills', billInput(['discount' => 100, 'discount_reason' => 'Staff', 'pay_amount' => 300]))->json('id');

    $this->postJson("/org/bills/{$id}/discount", ['amount' => 101, 'reason' => 'Poor patient'])->assertJsonValidationErrors(['amount' => 'Only 100 taka is still due.']);
    $this->post("/org/bills/{$id}/discount", ['amount' => 100, 'reason' => 'Poor patient'])->assertSessionHasNoErrors();
    $this->postJson('/org/bills', billInput(['discount' => 501]))->assertJsonValidationErrors(['discount' => 'The discount is more than the bill.']);

    $bill = PatientBill::query()->sole();
    expect($bill->only(['subtotal', 'discount', 'total', 'discount_reason']))->toBe(['subtotal' => 500.0, 'discount' => 200.0, 'total' => 300.0, 'discount_reason' => 'Staff; Poor patient'])
        ->and($bill->state())->toBe('paid');
});

it('does not let the front desk give a discount while making a bill', function (): void {
    $this->actingAs(billStaff($this->organization))->postJson('/org/bills', billInput(['discount' => 1]))->assertJsonValidationErrors(['discount' => 'You are not allowed to give a discount.']);
});

it('refuses a bill without a usable line', function (array $items, string $field): void {
    $this->postJson('/org/bills', billInput(['items' => $items]))->assertJsonValidationErrors($field);
})->with([
    'no lines' => [[], 'items'],
    'negative price' => [[['kind' => 'other', 'name' => 'ECG', 'quantity' => 1, 'unit_price' => -5]], 'items.0.unit_price'],
    'zero quantity' => [[['kind' => 'other', 'name' => 'ECG', 'quantity' => 0, 'unit_price' => 5]], 'items.0.quantity'],
    'no name' => [[['kind' => 'other', 'name' => '', 'quantity' => 1, 'unit_price' => 5]], 'items.0.name'],
]);

it('keeps bills inside the organization and its own chambers', function (): void {
    $id = $this->postJson('/org/bills', billInput())->json('id');
    $hidden = Appointment::factory()->create(['doctor_id' => $this->doctor->id, 'chamber_id' => $this->private->id, 'date' => today()]);
    $this->get("/org/bills/new?appointment={$hidden->id}")->assertNotFound();
    $this->postJson('/org/bills', billInput(['appointment_id' => $hidden->id]))->assertNotFound();

    $stranger = User::factory()->role(UserRole::Organization)->create();
    Organization::factory()->withOwner($stranger)->create(['type' => 'clinic']);
    $this->actingAs($stranger);

    $this->get("/org/bills/{$id}")->assertNotFound();
    $this->get("/org/bills/{$id}/receipt")->assertNotFound();
    $this->postJson("/org/bills/{$id}/payments", moneyInput(1))->assertNotFound();
    $this->postJson("/org/bills/{$id}/refunds", moneyInput(1, ['reason' => 'Mistake']))->assertNotFound();
    $this->postJson('/org/bills', billInput(['doctor_id' => $this->doctor->id]))->assertJsonValidationErrors('doctor_id');
    $this->get('/org/bills')->assertInertia(fn (Assert $page) => $page->has('bills', 0));

    $this->postJson('/org/bills', billInput())->assertCreated();
    expect(PatientBill::query()->latest('id')->first()->number())->toBe('B-00001');
});

it('finds bills by patient, phone, number and state', function (string $query, int $found): void {
    $this->postJson('/org/bills', billInput(['patient_name' => 'Karim', 'patient_phone' => '01711111111', 'pay_amount' => 500]));
    $this->postJson('/org/bills', billInput());

    $this->get("/org/bills?{$query}")->assertInertia(fn (Assert $page) => $page->has('bills', 1)->where('bills.0.number', "B-0000{$found}"));
})->with([['search=karim', 1], ['search=017111', 1], ['search=B-00002', 2], ['state=due', 2], ['state=paid', 1]]);

it('closes the day per person and method, and shows staff only their own money', function (): void {
    $this->travelTo(today()->subDay()->setTime(12, 0));
    $this->postJson('/org/bills', billInput(['pay_amount' => 500]));
    $this->travelBack();

    $desk = billStaff($this->organization);
    $id = $this->actingAs($desk)->postJson('/org/bills', billInput(['pay_amount' => 300, 'pay_method' => 'cash']))->json('id');
    $this->actingAs($this->owner)->post("/org/bills/{$id}/payments", moneyInput(200, ['method' => 'nagad']));
    $this->post("/org/bills/{$id}/refunds", moneyInput(50, ['reason' => 'Extra taken']));

    $this->get('/org/day-closing')->assertInertia(fn (Assert $page) => $page
        ->component('Org/Bills/Closing')->where('everyone', true)->has('closing.rows', 2)
        ->where('closing.methods.cash', 250)->where('closing.methods.nagad', 200)
        ->where('closing.received', 500)->where('closing.refunded', 50)->where('closing.net', 450)
        ->where('closing.bills.count', 1));

    $this->actingAs($desk)->get('/org/day-closing')->assertInertia(fn (Assert $page) => $page
        ->where('everyone', false)->has('closing.rows', 1)->where('closing.rows.0.name', 'Front Desk')->where('closing.net', 300));

    $this->actingAs(billStaff($this->organization, OrgRole::Viewer))->get('/org/day-closing')->assertForbidden();
});

it('prints a receipt on both papers with patient text escaped', function (): void {
    $id = $this->postJson('/org/bills', billInput(['patient_name' => '<b>Rahela</b>', 'pay_amount' => 200]))->json('id');

    $this->get("/org/bills/{$id}/receipt?paper=80mm")->assertOk()->assertSee('size: 80mm', false)->assertSee('Alpha Hospital')->assertSee('B-00001')->assertSee('<b>Rahela</b>')->assertDontSee('<b>Rahela</b>', false);
    $this->get("/org/bills/{$id}/receipt?paper=a5")->assertOk()->assertSee('size: A5', false);
});
