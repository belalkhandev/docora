<?php

use App\Modules\Appointments\Models\Appointment;
use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Organizations\Enums\LabOrderStatus;
use App\Modules\Organizations\Enums\MembershipStatus;
use App\Modules\Organizations\Models\LabOrder;
use App\Modules\Organizations\Models\LabTest;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationDoctor;
use App\Modules\Organizations\Models\PatientBill;
use App\Modules\Portal\Http\Middleware\EnsurePatientSession;
use App\Modules\Prescriptions\Models\Catalog\Investigation;
use App\Modules\Prescriptions\Models\Prescription;
use App\Modules\Prescriptions\Support\RxDefaults;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    Storage::fake('local');
    $this->seed(CatalogSeeder::class);
    $this->owner = User::factory()->role(UserRole::Organization)->create();
    $this->organization = Organization::factory()->withOwner($this->owner)->create(['type' => 'hospital', 'name' => 'Alpha Hospital']);
    $this->doctorUser = User::factory()->create();
    $this->doctor = Doctor::factory()->create(['user_id' => $this->doctorUser->id]);
    $this->chamber = Chamber::factory()->create(['doctor_id' => $this->doctor->id]);
    OrganizationDoctor::query()->create([
        'organization_id' => $this->organization->id, 'doctor_id' => $this->doctor->id, 'status' => MembershipStatus::Active, 'joined_at' => now(),
        'appointments_enabled' => true, 'appointment_chambers' => [$this->chamber->id],
    ]);
    $this->cbc = LabTest::query()->create(['organization_id' => $this->organization->id, 'name' => 'CBC', 'price' => 400]);
    $this->actingAs($this->owner);
});

function labBill($test, array $overrides = []): LabOrder
{
    $id = $test->actingAs($test->owner)->postJson('/org/bills', [
        'request_key' => (string) Str::uuid(), 'patient_name' => 'Rahela Khatun', 'patient_phone' => '+8801711111111', 'doctor_id' => $test->doctor->id,
        'items' => [['kind' => 'lab', 'lab_test_id' => $test->cbc->id, 'name' => 'CBC', 'quantity' => 1, 'unit_price' => 400]], ...$overrides,
    ])->assertCreated()->json('id');

    return LabOrder::query()->where('patient_bill_id', $id)->firstOrFail();
}

function labReport($test, LabOrder $order, string $name = 'report.pdf'): void
{
    $file = str_ends_with($name, '.pdf') ? UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n{$name}") : UploadedFile::fake()->image($name);
    $test->actingAs($test->owner)->post("/org/lab/{$order->id}/report", ['report' => $file])->assertSessionHasNoErrors();
}

it('bills a lab test at the listed price, whatever the browser sends', function (): void {
    $order = labBill($this, ['items' => [['kind' => 'lab', 'lab_test_id' => $this->cbc->id, 'name' => 'Free test', 'quantity' => 5, 'unit_price' => 1]]]);

    expect($order->only(['name', 'status']))->toBe(['name' => 'CBC', 'status' => LabOrderStatus::Ordered])
        ->and(PatientBill::query()->sole()->total)->toBe(400.0);
});

it('refuses a test that is switched off or belongs to another organization', function (bool $foreign): void {
    $test = $foreign
        ? LabTest::query()->create(['organization_id' => Organization::factory()->create()->id, 'name' => 'ESR', 'price' => 100])
        : LabTest::query()->create(['organization_id' => $this->organization->id, 'name' => 'ESR', 'price' => 100, 'is_active' => false]);

    $this->postJson('/org/bills', ['request_key' => (string) Str::uuid(), 'patient_name' => 'Rahela', 'items' => [['kind' => 'lab', 'lab_test_id' => $test->id, 'name' => 'ESR', 'quantity' => 1, 'unit_price' => 100]]])
        ->assertJsonValidationErrors(['items.0.lab_test_id' => 'no longer in your list']);
    expect(PatientBill::query()->count())->toBe(0);
})->with(['switched off' => false, 'another organization' => true]);

it('offers the tests of a completed prescription until they are billed, and never those of a draft', function (): void {
    $appointment = Appointment::factory()->create(['doctor_id' => $this->doctor->id, 'chamber_id' => $this->chamber->id, 'date' => today()]);
    $patient = sharedPatient($this->doctor, ['name' => 'Rahela', 'phone' => '01711111111']);

    foreach (['finalized' => ['cbc', 'MRI Brain'], 'draft' => ['Secret test']] as $status => $names) {
        $prescription = Prescription::query()->create([
            'doctor_id' => $this->doctor->id, 'patient_id' => $patient->id, 'appointment_id' => $appointment->id, 'status' => $status, 'number' => $status === 'finalized' ? 'RX-1' : null,
            'revision' => 1, 'lock_version' => 1, 'date' => today()->toDateString(), 'finalized_at' => $status === 'finalized' ? now() : null, 'content' => RxDefaults::content(),
        ]);
        foreach ($names as $position => $name) {
            $prescription->investigations()->create(['position' => $position + 10, 'investigation_id' => Investigation::query()->create(['en' => $name])->id]);
        }
    }

    $this->get("/org/bills/new?appointment={$appointment->id}")->assertInertia(fn (Assert $page) => $page
        ->where('appointment.prescribed', [['name' => 'cbc', 'test_id' => $this->cbc->id], ['name' => 'MRI Brain', 'test_id' => null]]));

    labBill($this, ['appointment_id' => $appointment->id]);
    $this->get("/org/bills/new?appointment={$appointment->id}")->assertInertia(fn (Assert $page) => $page->where('appointment.prescribed', [['name' => 'MRI Brain', 'test_id' => null]]));
});

it('moves a test one step at a time and needs a report before it is ready', function (): void {
    $order = labBill($this);
    $move = fn (string $status) => $this->patchJson("/org/lab/{$order->id}/status", ['status' => $status]);

    $move('ready')->assertJsonValidationErrors(['status' => 'Upload the report first.']);
    $move('delivered')->assertJsonValidationErrors('status');
    $move('collected')->assertSessionHasNoErrors();
    labReport($this, $order);
    $move('delivered')->assertSessionHasNoErrors();

    expect($order->refresh()->status)->toBe(LabOrderStatus::Delivered)->and($order->delivered_at)->not->toBeNull();
    $this->get('/org/lab')->assertInertia(fn (Assert $page) => $page->component('Org/Lab/Index')->has('orders', 0));
    $this->get('/org/lab?status=delivered&search=rahela')->assertInertia(fn (Assert $page) => $page->has('orders', 1)->where('orders.0.bill_number', 'B-00001'));
});

it('replaces a report, removes the old file and tells the doctor again', function (): void {
    $order = labBill($this);
    labReport($this, $order);
    $old = $order->refresh()->report_path;
    $order->update(['doctor_seen_at' => now()]);

    labReport($this, $order, 'photo.jpg');

    Storage::disk('local')->assertMissing($old)->assertExists($order->refresh()->report_path);
    expect($order->doctor_seen_at)->toBeNull();
});

it('refuses a file that is not a report', function (): void {
    $order = labBill($this);

    // A real file: fake ones take their type from the name instead of what is inside.
    $page = tempnam(sys_get_temp_dir(), 'lab');
    file_put_contents($page, '<html><script>alert(1)</script></html>');

    $this->postJson("/org/lab/{$order->id}/report", ['report' => new UploadedFile($page, 'report.pdf', 'application/pdf', null, true)])
        ->assertJsonValidationErrors(['report' => 'Choose a PDF or a JPG, PNG or WebP photo.']);
    expect($order->refresh()->report_path)->toBeNull();
});

it('opens a report for the ordering doctor only, and marks it seen', function (): void {
    $order = labBill($this);
    $this->actingAs($this->doctorUser)->get("/dashboard/lab-reports/{$order->id}")->assertNotFound();
    labReport($this, $order);

    $this->actingAs($this->doctorUser)->get('/dashboard/lab-reports')->assertInertia(fn (Assert $page) => $page
        ->component('Dashboard/LabReports')->has('reports', 1)->where('reports.0.seen', false)->where('panel.labReports', ['total' => 1, 'unseen' => 1]));
    $this->get("/dashboard/lab-reports/{$order->id}")->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
    expect($order->refresh()->doctor_seen_at)->not->toBeNull();

    $other = User::factory()->create();
    Doctor::factory()->create(['user_id' => $other->id]);
    $this->actingAs($other)->get("/dashboard/lab-reports/{$order->id}")->assertNotFound();
    $this->get('/dashboard/lab-reports')->assertInertia(fn (Assert $page) => $page->has('reports', 0));
});

it('opens a report for the patient\'s own phone only', function (): void {
    $order = labBill($this);
    labReport($this, $order);
    auth()->logout();

    $this->get("/patient/reports/{$order->id}")->assertRedirect('/patient/login');
    $this->withSession([EnsurePatientSession::KEY => '01711111111'])->get('/patient/reports')->assertInertia(fn (Assert $page) => $page
        ->component('Portal/Reports')->has('reports', 1)->where('reports.0.place', 'Alpha Hospital'));
    $this->get("/patient/reports/{$order->id}")->assertOk();

    $this->withSession([EnsurePatientSession::KEY => '01922222222'])->get("/patient/reports/{$order->id}")->assertNotFound();
    $this->get('/patient/reports')->assertInertia(fn (Assert $page) => $page->has('reports', 0));
});

it('lets a patient sign in who only had a lab test', function (): void {
    labBill($this);
    auth()->logout();

    $this->post('/patient/login', ['phone' => '01711111111'])->assertRedirect('/patient/verify');
    $this->post('/patient/verify', ['code' => '123456'])->assertRedirect('/patient');
    $this->get('/patient')->assertInertia(fn (Assert $page) => $page->where('account.name', 'Rahela Khatun'));
});

it('hides the report of a cancelled bill from everyone', function (): void {
    $order = labBill($this);
    labReport($this, $order);
    $this->postJson("/org/bills/{$order->patient_bill_id}/cancel", ['reason' => 'Wrong patient'])->assertSessionHasNoErrors();

    $this->get("/org/lab/{$order->id}/report")->assertNotFound();
    $this->actingAs($this->doctorUser)->get("/dashboard/lab-reports/{$order->id}")->assertNotFound();
    $this->withSession([EnsurePatientSession::KEY => '01711111111'])->get("/patient/reports/{$order->id}")->assertNotFound();
});

it('keeps lab work and prices inside the organization', function (): void {
    $order = labBill($this);
    labReport($this, $order);
    $stranger = User::factory()->role(UserRole::Organization)->create();
    Organization::factory()->withOwner($stranger)->create(['type' => 'clinic']);
    $this->actingAs($stranger);

    $this->get("/org/lab/{$order->id}/report")->assertNotFound();
    $this->patchJson("/org/lab/{$order->id}/status", ['status' => 'delivered'])->assertNotFound();
    $this->postJson("/org/lab/{$order->id}/report", ['report' => UploadedFile::fake()->image('x.jpg')])->assertNotFound();
    $this->putJson("/org/lab/tests/{$this->cbc->id}", ['name' => 'CBC', 'price' => 1, 'is_active' => true])->assertNotFound();
    $this->get('/org/lab')->assertInertia(fn (Assert $page) => $page->has('orders', 0));
    expect(Storage::disk('local')->allFiles('lab'))->toHaveCount(1);
});

it('keeps one price per test and leaves made bills alone when it changes', function (): void {
    labBill($this);
    $this->postJson('/org/lab/tests', ['name' => 'cbc', 'price' => 300, 'is_active' => true])->assertJsonValidationErrors(['name' => 'This test is already in your list.']);
    $this->putJson("/org/lab/tests/{$this->cbc->id}", ['name' => 'CBC', 'price' => 450.5, 'is_active' => true])->assertSessionHasNoErrors();

    expect($this->cbc->refresh()->price)->toBe(450.5)->and(PatientBill::query()->sole()->total)->toBe(400.0);
});
