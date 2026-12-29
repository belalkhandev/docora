<?php

use App\Modules\Appointments\Models\Appointment;
use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Catalog\Models\Area;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Organizations\Enums\MembershipStatus;
use App\Modules\Organizations\Enums\OrganizationStatus;
use App\Modules\Organizations\Enums\OrgPermission;
use App\Modules\Organizations\Enums\OrgRole;
use App\Modules\Organizations\Models\LabTest;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationActivity;
use App\Modules\Organizations\Models\OrganizationDoctor;
use App\Modules\Organizations\Models\OrganizationMember;
use App\Modules\Organizations\Models\PatientBill;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

beforeEach(function (): void {
    $this->seed(CatalogSeeder::class);
    $this->organization = Organization::factory()->withOwner(User::factory()->role(UserRole::Organization)->create())->create(['type' => 'hospital', 'name' => 'Alpha Hospital']);
    $this->doctor = Doctor::factory()->create(['user_id' => User::factory()->create()->id]);
    $this->chamber = Chamber::factory()->create(['doctor_id' => $this->doctor->id, 'fee' => 800]);
    $this->private = Chamber::factory()->create(['doctor_id' => $this->doctor->id]);
    $this->membership = OrganizationDoctor::query()->create([
        'organization_id' => $this->organization->id, 'doctor_id' => $this->doctor->id, 'status' => MembershipStatus::Active, 'joined_at' => now(),
        'appointments_enabled' => true, 'appointment_chambers' => [$this->chamber->id],
    ]);
});

function appStaff(Organization $organization, OrgRole $role = OrgRole::Reception): User
{
    $user = User::factory()->role(UserRole::Organization)->create(['name' => 'Front Desk']);
    OrganizationMember::query()->create(['organization_id' => $organization->id, 'user_id' => $user->id, 'role' => $role]);
    Sanctum::actingAs($user);

    return $user;
}

function appVisit($test, array $values = []): Appointment
{
    return Appointment::factory()->create(['doctor_id' => $test->doctor->id, 'chamber_id' => $test->chamber->id, 'date' => today(), 'visit_type' => 'new', ...$values]);
}

it('tells the app where somebody works and what they may do there', function (): void {
    $user = appStaff($this->organization);
    $closed = Organization::factory()->create(['type' => 'clinic', 'name' => 'Beta Clinic', 'status' => OrganizationStatus::Suspended]);
    OrganizationMember::query()->create(['organization_id' => $closed->id, 'user_id' => $user->id, 'role' => OrgRole::Owner]);

    $this->getJson('/api/v1/auth/me')->assertOk()
        ->assertJsonPath('data.role', 'organization')
        ->assertJsonCount(2, 'data.organizations')
        ->assertJsonPath('data.organizations.0.name', 'Alpha Hospital')
        ->assertJsonPath('data.organizations.0.role', 'reception')
        ->assertJsonPath('data.organizations.0.permissions', array_column(OrgRole::Reception->permissions(), 'value'))
        ->assertJsonPath('data.organizations.0.chambers', [['id' => $this->chamber->id, 'name' => $this->chamber->name, 'doctor_id' => $this->doctor->id, 'doctor_name' => $this->doctor->fullName()]])
        ->assertJsonPath('data.organizations.1.suspended', true)
        ->assertJsonPath('data.organizations.1.permissions', []);
});

it('works in the organization the app names, and only for its staff', function (): void {
    $user = appStaff($this->organization);
    $second = Organization::factory()->create(['type' => 'hospital']);
    OrganizationMember::query()->create(['organization_id' => $second->id, 'user_id' => $user->id, 'role' => OrgRole::Reception]);
    $foreign = Organization::factory()->create(['type' => 'hospital']);
    $bill = ['request_key' => (string) Str::uuid(), 'patient_name' => 'Rahela', 'items' => [['kind' => 'other', 'name' => 'Dressing', 'quantity' => 1, 'unit_price' => 250]]];

    $id = $this->postJson('/api/v1/org/bills', $bill, ['X-Docora-Organization' => $second->id])->assertCreated()->json('data.id');
    $this->postJson('/api/v1/org/bills', [...$bill, 'request_key' => (string) Str::uuid()], ['X-Docora-Organization' => $foreign->id])->assertForbidden();

    expect(PatientBill::query()->sole()->organization_id)->toBe($second->id);
    $this->getJson("/api/v1/org/bills/{$id}", ['X-Docora-Organization' => $this->organization->id])->assertNotFound();
});

it('books, calls and finishes a patient in the chambers the clinic runs', function (): void {
    appStaff($this->organization);
    $booking = ['chamber_id' => $this->chamber->id, 'date' => today()->toDateString(), 'patient_name' => 'Rahela Khatun', 'patient_phone' => '01711111111', 'patient_gender' => 'female', 'patient_age' => 40, 'status' => 'confirmed', 'visit_type' => 'new'];

    $id = $this->postJson('/api/v1/org/appointments', $booking)->assertCreated()->assertJsonPath('data.serial', 1)->assertJsonPath('data.doctor_name', $this->doctor->fullName())->json('data.id');
    $this->postJson('/api/v1/org/appointments', [...$booking, 'chamber_id' => $this->private->id])->assertJsonValidationErrors('chamber_id');
    $this->getJson("/api/v1/org/queue/{$this->private->id}")->assertNotFound();

    $this->getJson('/api/v1/org/today')->assertOk()->assertJsonCount(1, 'data.chambers')->assertJsonPath('data.chambers.0.waiting', 1)->assertJsonPath('data.chambers.0.doctor_name', $this->doctor->fullName());
    $this->postJson("/api/v1/org/queue/{$this->chamber->id}/next")->assertOk()->assertJsonPath('data.appointments.0.id', $id)->assertJsonPath('data.state.now', 1);
    $this->patchJson("/api/v1/org/appointments/{$id}/status", ['status' => 'completed'])->assertOk()->assertJsonPath('data.status', 'completed');

    expect(OrganizationActivity::query()->pluck('action')->all())->toBe(['appointment.booked', 'appointment.status']);
});

it('tells whether the called patient is still inside, and gives the page for the waiting room to who calls patients', function (): void {
    appStaff($this->organization);
    $visit = appVisit($this, ['status' => 'confirmed', 'serial' => 1, 'called_at' => null]);
    $today = fn (string $path) => $this->getJson('/api/v1/org/today')->assertOk()->json("data.{$path}");

    expect($today('chambers.0.in_room'))->toBeFalse();
    $this->postJson("/api/v1/org/queue/{$this->chamber->id}/next")->assertOk();
    expect($today('chambers.0.in_room'))->toBeTrue();
    $this->patchJson("/api/v1/org/appointments/{$visit->id}/status", ['status' => 'completed'])->assertOk();
    expect($today('chambers.0.in_room'))->toBeFalse()
        ->and($today('chambers.0.now'))->toBe(1);

    $this->get($today('screen_url'))->assertOk()->assertSee('Alpha Hospital')->assertDontSee($visit->patient_name);
});

it('shows in the list of bills what was given back', function (): void {
    appStaff($this->organization, OrgRole::Manager);
    $id = $this->postJson('/api/v1/org/bills', [
        'request_key' => (string) Str::uuid(), 'patient_name' => 'Rahela', 'pay_amount' => 250, 'pay_method' => 'cash',
        'items' => [['kind' => 'other', 'name' => 'Dressing', 'quantity' => 1, 'unit_price' => 250]],
    ])->assertCreated()->json('data.id');
    $this->postJson("/api/v1/org/bills/{$id}/refunds", ['request_key' => (string) Str::uuid(), 'amount' => 250, 'method' => 'cash', 'reason' => 'Not done'])->assertOk();

    $this->getJson('/api/v1/org/bills')->assertOk()->assertJsonPath('data.0.paid', 250)->assertJsonPath('data.0.refunded', 250);
});

it('makes a bill from a visit, takes the rest of the money and closes the day', function (): void {
    appStaff($this->organization);
    $visit = appVisit($this);

    $this->getJson("/api/v1/org/bills/draft?appointment={$visit->id}")->assertOk()->assertJsonPath('data.appointment.fee', 800)->assertJsonPath('data.can_discount', false);
    $id = $this->postJson('/api/v1/org/bills', [
        'request_key' => (string) Str::uuid(), 'appointment_id' => $visit->id, 'patient_name' => 'Rahela', 'pay_amount' => 500, 'pay_method' => 'cash',
        'items' => [['kind' => 'consultation', 'name' => "Doctor's fee", 'quantity' => 1, 'unit_price' => 800]],
    ])->assertCreated()->json('data.id');

    $this->getJson('/api/v1/org/appointments')->assertOk()->assertJsonPath('data.0.bill', ['id' => $id, 'due' => 300]);
    $this->postJson("/api/v1/org/bills/{$id}/payments", ['request_key' => (string) Str::uuid(), 'amount' => 300, 'method' => 'bkash'])
        ->assertOk()->assertJsonPath('data.bill.state', 'paid')->assertJsonPath('data.letterhead.name', 'Alpha Hospital')->assertJsonPath('data.can_adjust', false);
    $this->postJson("/api/v1/org/bills/{$id}/cancel", ['reason' => 'Mistake'])->assertForbidden();
    $this->getJson('/api/v1/org/day-closing')->assertOk()->assertJsonPath('data.closing.net', 800)->assertJsonPath('data.everyone', false);
});

it('takes a lab report from the phone and gives it back', function (): void {
    Storage::fake('local');
    appStaff($this->organization, OrgRole::Manager);
    $test = LabTest::query()->create(['organization_id' => $this->organization->id, 'name' => 'CBC', 'price' => 400]);
    $this->postJson('/api/v1/org/bills', ['request_key' => (string) Str::uuid(), 'patient_name' => 'Rahela', 'items' => [['kind' => 'lab', 'lab_test_id' => $test->id, 'name' => 'CBC', 'quantity' => 1, 'unit_price' => 400]]])->assertCreated();
    $id = $this->getJson('/api/v1/org/lab')->assertOk()->assertJsonPath('data.0.due', 400)->json('data.0.id');

    $this->patchJson("/api/v1/org/lab/{$id}/status", ['status' => 'ready'])->assertJsonValidationErrors('status');
    $this->post("/api/v1/org/lab/{$id}/report", ['report' => UploadedFile::fake()->createWithContent('notes.txt', 'hello')], ['Accept' => 'application/json'])->assertJsonValidationErrors('report');
    $this->post("/api/v1/org/lab/{$id}/report", ['report' => UploadedFile::fake()->createWithContent('cbc.pdf', "%PDF-1.4\nCBC")], ['Accept' => 'application/json'])->assertOk()->assertJsonPath('data.status', 'ready');

    $this->get("/api/v1/org/lab/{$id}/report")->assertOk()->assertHeader('content-type', 'application/pdf');
});

it('adds a chamber for a doctor and switches it off', function (): void {
    appStaff($this->organization, OrgRole::Manager);
    $days = array_map(fn (string $day): array => ['day' => $day, 'is_open' => $day === 'sunday', 'sessions' => [['opens_at' => '17:00', 'closes_at' => '21:00', 'limit' => 20]]], ['saturday', 'sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday']);
    $chamber = ['name' => 'Room 4', 'area' => Area::query()->first()->slug, 'address' => 'House 1', 'fee' => 700, 'slot_minutes' => 15, 'daily_limit' => 0, 'advance_days' => 7, 'auto_confirm' => true, 'schedule' => $days];
    $path = "/api/v1/org/doctors/{$this->membership->id}/chambers";

    $id = $this->postJson($path, $chamber)->assertOk()->assertJsonCount(1, 'data.chambers')->json('data.chambers.0.id');
    $this->patchJson("{$path}/{$id}/active", ['active' => false])->assertOk()->assertJsonPath('data.chambers.0.is_active', false);
    $this->putJson("{$path}/{$this->private->id}", $chamber)->assertNotFound();
});

it('enforces each staff role on each call of the app', function (): void {
    $member = OrganizationMember::query()->first();
    $calls = [
        ['get', 'today', OrgPermission::AppointmentsView],
        ['get', 'appointments', OrgPermission::AppointmentsView],
        ['post', 'appointments', OrgPermission::AppointmentsManage],
        ['patch', 'appointments/1/status', OrgPermission::AppointmentsView],
        ['get', 'queue/1', OrgPermission::AppointmentsStatus],
        ['post', 'queue/1/next', OrgPermission::AppointmentsStatus],
        ['post', 'queue/1/call/1', OrgPermission::AppointmentsStatus],
        ['post', 'queue/1/recall', OrgPermission::AppointmentsStatus],
        ['get', 'bills', OrgPermission::BillsManage],
        ['get', 'bills/draft', OrgPermission::BillsManage],
        ['post', 'bills', OrgPermission::BillsManage],
        ['get', 'bills/1', OrgPermission::BillsManage],
        ['post', 'bills/1/payments', OrgPermission::BillsManage],
        ['post', 'bills/1/refunds', OrgPermission::BillsAdjust],
        ['post', 'bills/1/discount', OrgPermission::BillsAdjust],
        ['post', 'bills/1/cancel', OrgPermission::BillsAdjust],
        ['get', 'lab', OrgPermission::LabManage],
        ['patch', 'lab/1/status', OrgPermission::LabManage],
        ['post', 'lab/1/report', OrgPermission::LabManage],
        ['get', 'lab/1/report', OrgPermission::LabManage],
        ['get', 'doctors', null],
        ['post', 'doctors', OrgPermission::DoctorsManage],
        ['post', 'doctors/invitations', OrgPermission::DoctorsManage],
        ['post', 'doctors/invitations/1/resend', OrgPermission::DoctorsManage],
        ['delete', 'doctors/invitations/1', OrgPermission::DoctorsManage],
        ['patch', "doctors/{$this->membership->id}/seat", OrgPermission::SeatsManage],
        ['get', "doctors/{$this->membership->id}/chambers", OrgPermission::DoctorsManage],
        ['post', "doctors/{$this->membership->id}/chambers", OrgPermission::DoctorsManage],
        ['put', "doctors/{$this->membership->id}/chambers/1", OrgPermission::DoctorsManage],
        ['patch', "doctors/{$this->membership->id}/chambers/1/active", OrgPermission::DoctorsManage],
        ['get', 'staff', OrgPermission::StaffManage],
        ['post', 'staff', OrgPermission::StaffManage],
        ['patch', "staff/{$member->id}", OrgPermission::StaffManage],
        ['delete', "staff/{$member->id}", OrgPermission::StaffManage],
        ['get', 'reports', OrgPermission::ReportsView],
    ];

    foreach (OrgRole::cases() as $role) {
        appStaff($this->organization, $role);

        foreach ($calls as [$method, $path, $permission]) {
            $status = $this->{$method.'Json'}("/api/v1/org/{$path}")->getStatusCode();
            $allowed = $permission === null || $role->can($permission);

            expect($status === 403)->toBe(! $allowed, "{$role->value} {$method} {$path} returned {$status}");
        }
    }
});

it('keeps doctors, patients and visitors out', function (?UserRole $role): void {
    if ($role !== null) {
        Sanctum::actingAs(User::factory()->role($role)->create());
    }

    $this->getJson('/api/v1/org/doctors')->assertStatus($role === null ? 401 : 403);
})->with(['doctor' => UserRole::Doctor, 'patient' => UserRole::Patient, 'visitor' => null]);
