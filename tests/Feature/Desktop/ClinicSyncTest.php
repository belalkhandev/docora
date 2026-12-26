<?php

use App\Modules\Appointments\Models\Appointment;
use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Chambers\Database\Factories\ChamberFactory;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Desktop\Models\Device;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Organizations\Enums\MembershipStatus;
use App\Modules\Organizations\Enums\OrgPermission;
use App\Modules\Organizations\Enums\OrgRole;
use App\Modules\Organizations\Models\LabTest;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationDoctor;
use App\Modules\Organizations\Models\OrganizationMember;
use App\Modules\Organizations\Models\PatientBill;
use App\Modules\Organizations\Services\PatientBillService;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;

const CLINIC = '/api/v1/desktop/clinic';

beforeEach(function (): void {
    $this->travelTo(now()->setTime(11, 0));
    $this->seed(CatalogSeeder::class);
    $this->owner = User::factory()->role(UserRole::Organization)->create();
    $this->organization = Organization::factory()->withOwner($this->owner)->create(['type' => 'hospital', 'name' => 'Alpha Hospital']);
    $this->doctor = Doctor::factory()->create(['user_id' => User::factory()->create()->id]);
    $schedule = ChamberFactory::schedule([], '09:00', '21:00');
    $this->chamber = Chamber::factory()->create(['doctor_id' => $this->doctor->id, 'fee' => 800, 'schedule' => $schedule]);
    $this->private = Chamber::factory()->create(['doctor_id' => $this->doctor->id, 'schedule' => $schedule]);
    $this->membership = OrganizationDoctor::query()->create([
        'organization_id' => $this->organization->id, 'doctor_id' => $this->doctor->id, 'status' => MembershipStatus::Active, 'joined_at' => now(),
        'appointments_enabled' => true, 'appointment_chambers' => [$this->chamber->id],
    ]);
});

function deskStaff(Organization $organization, OrgRole $role = OrgRole::Reception, ?array $permissions = null): User
{
    $user = User::factory()->role(UserRole::Organization)->create();
    OrganizationMember::query()->create(['organization_id' => $organization->id, 'user_id' => $user->id, 'role' => $role, 'permissions' => $permissions]);

    return $user;
}

/** Signs in on the website and turns offline use on, as the page does. */
function deskBrowser($test, User $user, string $name = 'Chrome on Windows'): Device
{
    $test->actingAs($user)->withHeader('Referer', config('app.url'));
    $id = $test->postJson(CLINIC.'/devices', ['device' => ['uid' => (string) Str::uuid(), 'name' => $name, 'platform' => 'web']])->assertCreated()->json('data.device.id');

    return Device::query()->findOrFail($id);
}

function useDesk($test, Device $device): mixed
{
    return $test->actingAs($device->user)->withHeaders(['Referer' => config('app.url'), Device::HEADER => $device->uid]);
}

function deskChange(string $type, array $data, ?string $uuid = null, ?string $at = null): array
{
    return ['id' => (string) Str::uuid(), 'type' => $type, 'uuid' => $uuid ?? (string) Str::uuid(), 'operation' => 'upsert', 'updated_at' => $at ?? now()->toIso8601String(), 'data' => $data];
}

function deskBooking(int $chamberId, array $overrides = []): array
{
    return ['reference' => 'APT-'.Str::upper(Str::random(8)), 'chamber_id' => $chamberId, 'patient_name' => 'Rahela Khatun', 'patient_phone' => '01711223344', 'patient_age' => 40,
        'patient_gender' => 'female', 'date' => now()->toDateString(), 'visit_type' => 'new', 'serial' => 1, 'status' => 'confirmed', 'source' => 'web', ...$overrides];
}

function deskBill(Device $device, int $number, float $amount = 500, array $overrides = []): array
{
    return ['temporary_number' => sprintf('%s-%04d', $device->code, $number), 'patient_name' => 'Rahela Khatun', 'items' => [['kind' => 'other', 'name' => 'Dressing', 'quantity' => 1, 'unit_price' => $amount]], 'discount' => 0, 'paid' => $amount, ...$overrides];
}

function pushDesk($test, Device $device, array ...$changes): array
{
    return useDesk($test, $device)->postJson(CLINIC.'/sync/push', ['changes' => $changes])->assertOk()->json('data.results');
}

function pullDesk($test, Device $device, int $cursor = 0): array
{
    return useDesk($test, $device)->getJson(CLINIC."/sync/pull?cursor={$cursor}")->assertOk()->json('data');
}

it('gives a front desk computer the appointments the clinic runs, its bills, and what it needs to go on alone', function (): void {
    $mine = Appointment::factory()->create(['doctor_id' => $this->doctor->id, 'chamber_id' => $this->chamber->id, 'date' => today()]);
    $theirs = Appointment::factory()->create(['doctor_id' => $this->doctor->id, 'chamber_id' => $this->private->id, 'date' => today(), 'patient_name' => 'Private Person']);
    LabTest::query()->create(['organization_id' => $this->organization->id, 'name' => 'CBC', 'price' => 400]);
    $this->actingAs($this->owner)->postJson('/org/bills', ['request_key' => (string) Str::uuid(), 'patient_name' => 'Karim', 'items' => [['kind' => 'other', 'name' => 'ECG', 'quantity' => 1, 'unit_price' => 300]], 'pay_amount' => 100, 'pay_method' => 'bkash'])->assertCreated();
    $device = deskBrowser($this, deskStaff($this->organization));

    $changes = collect(pullDesk($this, $device)['changes']);
    $profile = useDesk($this, $device)->getJson(CLINIC.'/profile')->assertOk()->json('data');

    expect($changes->firstWhere('uuid', $mine->uuid))->data->patient_name->toBe($mine->patient_name)
        ->and($changes->firstWhere('uuid', $theirs->uuid))->operation->toBe('delete')->data->toBeNull()
        ->and($changes->firstWhere('type', 'patient_bill')['data'])->number->toBe('B-00001')->paid->toEqual(100)->payments->toHaveCount(1)
        ->and($profile['chambers'])->toHaveCount(1)->and($profile['chambers'][0])->doctor_name->toBe($this->doctor->fullName())->fee->toBe(800)
        ->and($profile['lab_tests'][0]['name'])->toBe('CBC')
        ->and($profile['organization']['letterhead']['name'])->toBe('Alpha Hospital')
        ->and($profile['permissions'])->toContain('appointments.manage')->not->toContain('bills.adjust');
});

it('keeps bills and appointments from staff who may not see them', function (OrgPermission $kept, string $type): void {
    Appointment::factory()->create(['doctor_id' => $this->doctor->id, 'chamber_id' => $this->chamber->id, 'date' => today()]);
    $this->actingAs($this->owner)->postJson('/org/bills', ['request_key' => (string) Str::uuid(), 'patient_name' => 'Karim', 'items' => [['kind' => 'other', 'name' => 'ECG', 'quantity' => 1, 'unit_price' => 300]]])->assertCreated();
    $device = deskBrowser($this, deskStaff($this->organization, permissions: [$kept->value]));

    $shown = collect(pullDesk($this, $device)['changes'])->whereNotNull('data')->pluck('type')->unique()->all();

    expect($shown)->toBe([$type]);
})->with([[OrgPermission::AppointmentsView, 'appointment'], [OrgPermission::BillsManage, 'patient_bill']]);

it('has nothing to keep for staff who see neither', function (): void {
    $this->actingAs(deskStaff($this->organization, OrgRole::Lab))->withHeader('Referer', config('app.url'))
        ->postJson(CLINIC.'/devices', ['device' => ['uid' => (string) Str::uuid(), 'name' => 'Chrome']])->assertForbidden();
});

it('never gives one clinic the data of another, also when the person works at both', function (): void {
    $staff = deskStaff($this->organization);
    $device = deskBrowser($this, $staff);
    $other = Organization::factory()->withOwner(User::factory()->role(UserRole::Organization)->create())->create(['type' => 'hospital', 'name' => 'Beta Clinic']);
    OrganizationMember::query()->create(['organization_id' => $other->id, 'user_id' => $staff->id, 'role' => OrgRole::Admin]);
    $this->post('/org/switch', ['organization_id' => $other->id]);

    [$answer] = pushDesk($this, $device, deskChange('patient_bill', deskBill($device, 1)));

    expect($answer['status'])->toBe('applied')
        ->and(PatientBill::query()->sole()->organization_id)->toBe($this->organization->id)
        ->and(useDesk($this, $device)->getJson(CLINIC.'/profile')->json('data.organization.name'))->toBe('Alpha Hospital');

    OrganizationMember::query()->where('organization_id', $this->organization->id)->where('user_id', $staff->id)->delete();
    useDesk($this, $device)->getJson(CLINIC.'/sync/pull')->assertForbidden();
});

it('starts again when the clinic gets another chamber', function (): void {
    $device = deskBrowser($this, deskStaff($this->organization));
    Appointment::factory()->create(['doctor_id' => $this->doctor->id, 'chamber_id' => $this->private->id, 'date' => today(), 'patient_name' => 'New Here']);
    $cursor = pullDesk($this, $device)['cursor'];

    $this->membership->update(['appointment_chambers' => [$this->chamber->id, $this->private->id]]);

    expect(pullDesk($this, $device, $cursor))->reset->toBeTrue()->cursor->toBe(0)
        ->and(collect(pullDesk($this, $device)['changes'])->pluck('data.patient_name'))->toContain('New Here');
});

it('saves a visit and its bill from one push, on the day the bill was made', function (): void {
    $device = deskBrowser($this, deskStaff($this->organization));
    $made = now()->subDays(2)->setTime(17, 30);
    $visit = deskChange('appointment', deskBooking($this->chamber->id));
    $bill = deskChange('patient_bill', deskBill($device, 12, overrides: [
        'appointment_uuid' => $visit['uuid'], 'paid' => 600,
        'items' => [['kind' => 'consultation', 'name' => "Doctor's fee", 'quantity' => 1, 'unit_price' => 800]],
    ]), at: $made->toIso8601String());

    $answers = pushDesk($this, $device, $visit, $bill);

    $saved = PatientBill::query()->with('payments')->sole();
    expect(array_column($answers, 'status'))->toBe(['applied', 'applied'])
        ->and($answers[1]['record'])->number->toBe('B-00001')->temporary_number->toBe("{$device->code}-0012")->appointment_uuid->toBe($visit['uuid'])
        ->and($saved)->doctor_id->toBe($this->doctor->id)->paid->toBe(600.0)->created_by->toBe($device->user_id)
        ->and($saved->created_at->toDateTimeString())->toBe($made->toDateTimeString())
        ->and($saved->payments->sole()->method->value)->toBe('cash');

    $service = app(PatientBillService::class);
    expect($service->closing($this->organization->id, $made->toDateString(), null)['net'])->toBe(600.0)
        ->and($service->closing($this->organization->id, now()->toDateString(), null)['net'])->toBe(0.0);

    foreach (["{$device->code}-0012", 'B-00001'] as $number) {
        $this->actingAs($this->owner)->get("/org/bills?search={$number}")->assertInertia(fn (AssertableInertia $page) => $page->has('bills', 1)->where('bills.0.id', $saved->id));
    }

    $this->get("/org/bills/{$saved->id}/receipt")->assertSee("{$device->code}-0012")->assertSee('B-00001');
});

it('ends with the same totals whichever of two computers sends first', function (bool $firstComesFirst): void {
    $visit = Appointment::factory()->create(['doctor_id' => $this->doctor->id, 'chamber_id' => $this->chamber->id, 'date' => today()]);
    $fee = ['appointment_uuid' => $visit->uuid, 'items' => [['kind' => 'consultation', 'name' => "Doctor's fee", 'quantity' => 1, 'unit_price' => 800]], 'paid' => 800];
    $work = collect([1, 2])->map(function (int $desk) use ($fee): array {
        $device = deskBrowser($this, deskStaff($this->organization), "Desk {$desk}");

        return [$device, [deskChange('patient_bill', deskBill($device, 1, 100 * $desk)), deskChange('patient_bill', deskBill($device, 2, overrides: $fee))]];
    });

    foreach ($firstComesFirst ? $work : $work->reverse() as [$device, $changes]) {
        expect(array_column(pushDesk($this, $device, ...$changes), 'status'))->toBe(['applied', 'applied']);
        // The answer was lost, so everything is sent again.
        pushDesk($this, $device, ...$changes);
    }

    $closing = app(PatientBillService::class)->closing($this->organization->id, now()->toDateString(), null);
    expect($closing)->net->toBe(1900.0)->and($closing['bills'])->toMatchArray(['count' => 4, 'total' => 1900.0, 'due' => 0.0])
        ->and(PatientBill::query()->orderBy('sequence')->pluck('sequence')->all())->toBe([1, 2, 3, 4]);

    // Both desks took the fee of one visit. The money is counted, and staff are told.
    $this->actingAs($this->owner)->get('/org/day-closing')->assertInertia(fn (AssertableInertia $page) => $page->has('feesTakenTwice', 2)->where('feesTakenTwice.0.also_on.0', fn (string $number): bool => str_starts_with($number, 'B-')));
})->with([true, false]);

it('makes one bill of a request the server had saved before the internet went away', function (): void {
    $device = deskBrowser($this, deskStaff($this->organization));
    $key = (string) Str::uuid();
    useDesk($this, $device)->postJson('/org/bills', ['request_key' => $key, 'patient_name' => 'Karim', 'items' => [['kind' => 'other', 'name' => 'ECG', 'quantity' => 1, 'unit_price' => 300]], 'pay_amount' => 300, 'pay_method' => 'cash'])->assertCreated();

    [$answer] = pushDesk($this, $device, deskChange('patient_bill', deskBill($device, 3, 300), $key));

    expect($answer['record']['temporary_number'])->toBe("{$device->code}-0003")->and(PatientBill::query()->sole()->paid)->toBe(300.0);
});

it('checks a bill again by the rules of the website', function (array $overrides, string $code): void {
    $device = deskBrowser($this, deskStaff($this->organization));

    [$answer] = pushDesk($this, $device, deskChange('patient_bill', deskBill($device, 1, overrides: $overrides)));

    expect($answer)->status->toBe('rejected')->code->toBe($code)->and(PatientBill::query()->count())->toBe(0);
})->with([
    'a discount without the right to give one' => [['discount' => 100, 'paid' => 400], 'invalid'],
    'more money than the bill' => [['paid' => 501], 'invalid'],
    'the number of another computer' => [['temporary_number' => 'ZZZZ-0001'], 'invalid'],
    'a visit that was not sent yet' => [['appointment_uuid' => '0f0f0f0f-0000-4000-8000-000000000000'], 'missing'],
]);

it('refuses the bills of somebody who may no longer make them', function (): void {
    $device = deskBrowser($this, deskStaff($this->organization));
    OrganizationMember::query()->where('user_id', $device->user_id)->update(['permissions' => json_encode([OrgPermission::AppointmentsView->value])]);

    [$answer] = pushDesk($this, $device, deskChange('patient_bill', deskBill($device, 1)));

    expect($answer)->code->toBe('not_allowed')->and(PatientBill::query()->count())->toBe(0);
});

it('takes the price a test had while the computer was offline, and no other', function (): void {
    $this->actingAs($this->owner)->post('/org/lab/tests', ['name' => 'CBC', 'price' => 400, 'is_active' => true])->assertSessionHasNoErrors();
    $test = LabTest::query()->sole();
    $device = deskBrowser($this, deskStaff($this->organization));
    $this->travel(1)->days();
    $this->actingAs($this->owner)->put("/org/lab/tests/{$test->id}", ['name' => 'CBC', 'price' => 450, 'is_active' => false])->assertSessionHasNoErrors();
    $bill = fn (int $number, float $price): array => deskChange('patient_bill', deskBill($device, $number, overrides: ['items' => [['kind' => 'lab', 'lab_test_id' => $test->id, 'name' => 'CBC', 'quantity' => 1, 'unit_price' => $price]], 'paid' => $price]));

    [$old, $wrong] = pushDesk($this, $device, $bill(1, 400), $bill(2, 50));

    expect($old['status'])->toBe('applied')->and($wrong['code'])->toBe('invalid')->and(PatientBill::query()->sole()->total)->toBe(400.0);
});

it('takes the listed price of a test whose price never changed', function (): void {
    $test = LabTest::query()->create(['organization_id' => $this->organization->id, 'name' => 'ECG', 'price' => 300]);
    $device = deskBrowser($this, deskStaff($this->organization));

    [$answer] = pushDesk($this, $device, deskChange('patient_bill', deskBill($device, 1, overrides: ['items' => [['kind' => 'lab', 'lab_test_id' => $test->id, 'name' => 'ECG', 'quantity' => 1, 'unit_price' => 300]], 'paid' => 300])));

    expect($answer['status'])->toBe('applied');
});

it('records the money of a visit the clinic no longer runs', function (): void {
    $visit = Appointment::factory()->create(['doctor_id' => $this->doctor->id, 'chamber_id' => $this->chamber->id, 'date' => today()]);
    $device = deskBrowser($this, deskStaff($this->organization));
    $this->membership->update(['appointments_enabled' => false, 'status' => MembershipStatus::Removed]);

    [$bill, $booking] = pushDesk($this, $device,
        deskChange('patient_bill', deskBill($device, 1, overrides: ['appointment_uuid' => $visit->uuid, 'doctor_id' => $this->doctor->id, 'doctor_name' => 'Dr. Left'])),
        deskChange('appointment', deskBooking($this->chamber->id)));

    expect($bill['status'])->toBe('applied')->and(PatientBill::query()->sole())->appointment_id->toBeNull()->doctor_id->toBeNull()->doctor_name->toBe('Dr. Left')
        ->and($booking)->status->toBe('rejected')->code->toBe('invalid');
});

it('gives the real serial when somebody online took it, and refuses chambers the clinic does not run', function (): void {
    Appointment::factory()->create(['doctor_id' => $this->doctor->id, 'chamber_id' => $this->chamber->id, 'date' => today(), 'visit_type' => 'new', 'status' => 'confirmed', 'serial' => 1]);
    $theirs = Appointment::factory()->create(['doctor_id' => $this->doctor->id, 'chamber_id' => $this->private->id, 'date' => today()]);
    $device = deskBrowser($this, deskStaff($this->organization));

    [$mine, $private, $changed] = pushDesk($this, $device,
        deskChange('appointment', deskBooking($this->chamber->id)),
        deskChange('appointment', deskBooking($this->private->id, ['patient_phone' => '01711223355'])),
        deskChange('appointment', deskBooking($this->private->id, ['status' => 'cancelled']), $theirs->uuid));

    expect($mine)->status->toBe('applied')->and($mine['record']['serial'])->toBe(2)
        ->and($private['code'])->toBe('invalid')
        ->and($changed['code'])->toBe('not_allowed')->and($theirs->refresh()->status->value)->not->toBe('cancelled');
});

it('lets one computer take appointments without internet until staff choose otherwise', function (): void {
    $first = deskBrowser($this, deskStaff($this->organization), 'Desk 1');
    $second = deskBrowser($this, deskStaff($this->organization), 'Desk 2');
    expect($first->takes_bookings)->toBeTrue()->and($second->takes_bookings)->toBeFalse()
        ->and(useDesk($this, $second)->getJson(CLINIC.'/profile')->json('data.booking_device'))->toBe($first->user->name);

    $this->actingAs($this->owner)->patch("/org/devices/{$second->id}/bookings", ['takes_bookings' => true])->assertRedirect();
    expect(useDesk($this, $second)->postJson(CLINIC.'/sync/status', [])->json('data.takes_bookings'))->toBeTrue();

    $this->actingAs($this->owner)->delete("/org/devices/{$second->id}")->assertRedirect();
    $this->actingAs($this->owner)->delete("/org/devices/{$first->id}")->assertRedirect();
    useDesk($this, $first)->getJson(CLINIC.'/sync/pull')->assertForbidden();
    expect(deskBrowser($this, deskStaff($this->organization), 'Desk 3')->takes_bookings)->toBeTrue();
});

it('keeps taking appointments on the same computer when the next shift signs in', function (): void {
    $morning = deskBrowser($this, deskStaff($this->organization), 'Desk 1');
    useDesk($this, $morning)->postJson(CLINIC.'/logout')->assertOk();
    $other = deskBrowser($this, deskStaff($this->organization), 'Desk 2');

    $this->actingAs($evening = deskStaff($this->organization))
        ->postJson(CLINIC.'/devices', ['device' => ['uid' => $morning->uid, 'name' => 'Desk 1', 'platform' => 'web']])->assertCreated();

    expect($other->takes_bookings)->toBeFalse()->and(Device::query()->where('takes_bookings', true)->sole()->user_id)->toBe($evening->id);
});

it('lists the devices of the own organization only, for people who manage staff', function (): void {
    $device = deskBrowser($this, deskStaff($this->organization));
    $stranger = User::factory()->role(UserRole::Organization)->create();
    Organization::factory()->withOwner($stranger)->create(['type' => 'hospital']);

    $this->flushHeaders()->actingAs($this->owner)->get('/org/devices')->assertInertia(fn (AssertableInertia $page) => $page->component('Org/Devices')->has('devices', 1)->where('devices.0.takes_bookings', true));
    $this->actingAs($device->user)->get('/org/devices')->assertForbidden();
    $this->actingAs($stranger)->get('/org/devices')->assertInertia(fn (AssertableInertia $page) => $page->has('devices', 0));
    $this->actingAs($stranger)->delete("/org/devices/{$device->id}")->assertNotFound();
});

it('warns at the day closing while a computer may still hold bills of that day', function (): void {
    $device = deskBrowser($this, deskStaff($this->organization), 'Desk 1');
    $unsent = function (string $date): array {
        return $this->flushHeaders()->actingAs($this->owner)->get("/org/day-closing?date={$date}")->inertiaProps('unsent');
    };
    $today = now()->toDateString();
    expect($unsent($today))->toBe([]);

    useDesk($this, $device)->postJson(CLINIC.'/sync/status', ['pending' => ['patient_bill' => 2], 'failed' => 2])->assertOk();
    expect($unsent($today)[0])->name->toBe('Desk 1')->bills->toBe(2);

    useDesk($this, $device)->postJson(CLINIC.'/sync/status', ['pending' => []])->assertOk();
    $this->travel(30)->minutes();
    expect($unsent($today)[0])->name->toBe('Desk 1')->bills->toBe(0)
        ->and($unsent(now()->subDay()->toDateString()))->toBe([]);

    $this->travel(9)->days();
    expect($unsent($today))->toHaveCount(1)->and($unsent(now()->toDateString()))->toBe([]);

    $device->update(['revoked_at' => now()]);
    expect($unsent($today))->toBe([]);
});
