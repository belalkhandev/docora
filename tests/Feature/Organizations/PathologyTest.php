<?php

use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Organizations\Enums\LabOrderStatus;
use App\Modules\Organizations\Enums\LabReportStatus;
use App\Modules\Organizations\Enums\MembershipStatus;
use App\Modules\Organizations\Enums\OrganizationType;
use App\Modules\Organizations\Enums\OrgCapability;
use App\Modules\Organizations\Enums\OrgRole;
use App\Modules\Organizations\Models\LabAccessory;
use App\Modules\Organizations\Models\LabOrder;
use App\Modules\Organizations\Models\LabPackage;
use App\Modules\Organizations\Models\LabReport;
use App\Modules\Organizations\Models\LabSignatory;
use App\Modules\Organizations\Models\LabTest;
use App\Modules\Organizations\Models\LabTestParameter;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationDoctor;
use App\Modules\Organizations\Models\PatientBill;
use App\Modules\Organizations\Support\LabTestLibrary;
use App\Modules\Portal\Http\Middleware\EnsurePatientSession;
use App\Modules\Portal\Services\ClosedAccounts;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    Storage::fake('local');
    $this->seed(CatalogSeeder::class);
    $this->owner = User::factory()->role(UserRole::Organization)->create(['name' => 'Olive Owner']);
    $this->organization = Organization::factory()->type(OrganizationType::Diagnostic)->withOwner($this->owner)->create(['name' => 'Precision Diagnostic']);
    $this->doctorUser = User::factory()->create();
    $this->doctor = Doctor::factory()->create(['user_id' => $this->doctorUser->id]);
    OrganizationDoctor::query()->create(['organization_id' => $this->organization->id, 'doctor_id' => $this->doctor->id, 'status' => MembershipStatus::Active, 'joined_at' => now()]);
    $this->cbc = LabTest::query()->create(['organization_id' => $this->organization->id, 'name' => 'CBC', 'price' => 400, 'report_kind' => 'values', 'department' => 'haematology', 'sample' => 'Blood', 'report_hours' => 24]);
    $this->haemoglobin = $this->cbc->parameters()->create(['position' => 0, 'name' => 'Haemoglobin', 'kind' => 'number', 'unit' => 'g/dL', 'low' => 13, 'high' => 17, 'female_low' => 12, 'female_high' => 15.5]);
    $this->film = $this->cbc->parameters()->create(['position' => 1, 'name' => 'Malaria parasite', 'kind' => 'choice', 'choices' => ['Not found', 'Found'], 'normal_text' => 'Not found']);
    $this->actingAs($this->owner);
});

function pathologyStaff($test, OrgRole $role): User
{
    $user = User::factory()->role(UserRole::Organization)->create();
    $test->organization->members()->create(['user_id' => $user->id, 'role' => $role]);

    return $user;
}

function pathologyBill($test, array $overrides = []): PatientBill
{
    $id = $test->actingAs($test->owner)->postJson('/org/bills', [
        'request_key' => (string) Str::uuid(), 'patient_name' => 'Rahela Khatun', 'patient_phone' => '+8801711111111', 'patient_gender' => 'female', 'patient_age' => '35 years', 'doctor_id' => $test->doctor->id,
        'items' => [['kind' => 'lab', 'lab_test_id' => $test->cbc->id, 'name' => 'CBC', 'quantity' => 1, 'unit_price' => 400]], ...$overrides,
    ])->assertCreated()->json('id');

    return PatientBill::query()->findOrFail($id);
}

function pathologyResults($test, LabOrder $order, string $step, array $overrides = [])
{
    return $test->put("/org/lab/{$order->id}/results", [
        'step' => $step, 'version' => $order->report()->value('version') ?? 0, 'sample' => 'Blood',
        'results' => [
            ['parameter_id' => $test->haemoglobin->id, 'value' => '9.8'],
            ['parameter_id' => $test->film->id, 'value' => 'Not found'],
        ],
        ...$overrides,
    ]);
}

function releasedOrder($test): LabOrder
{
    $order = pathologyBill($test)->labOrders()->sole();
    pathologyResults($test, $order, 'release')->assertSessionHasNoErrors();

    return $order->fresh();
}

it('gives the pathology system to diagnostic centres only', function (OrganizationType $type): void {
    $owner = User::factory()->role(UserRole::Organization)->create();
    $organization = Organization::factory()->type($type)->withOwner($owner)->create();
    $this->actingAs($owner);

    expect($type->can(OrgCapability::Pathology))->toBeFalse();
    foreach (['/org/lab/bills/1', '/org/lab/1/results', '/org/lab/1/print', '/org/lab/setup/tests/new', '/org/lab/setup/library', '/org/lab/setup/packages', '/org/lab/setup/accessories', '/org/lab/setup/print', '/org/bills/patients'] as $path) {
        $this->get($path)->assertNotFound();
    }
    $this->postJson('/org/lab/setup/library', ['tests' => [['key' => 'cbc', 'price' => 400]]])->assertNotFound();
    expect(LabTest::query()->where('organization_id', $organization->id)->exists())->toBeFalse();
})->with(array_values(array_filter(OrganizationType::cases(), fn (OrganizationType $type): bool => $type !== OrganizationType::Diagnostic)));

it('refuses packages and accessories on the bill of another kind of organization', function (string $kind, string $field): void {
    $owner = User::factory()->role(UserRole::Organization)->create();
    $hospital = Organization::factory()->withOwner($owner)->create();
    $package = LabPackage::query()->create(['organization_id' => $hospital->id, 'name' => 'Checkup', 'price' => 900]);

    $this->actingAs($owner)->postJson('/org/bills', ['request_key' => (string) Str::uuid(), 'patient_name' => 'Rahela', 'items' => [['kind' => $kind, 'lab_package_id' => $package->id, 'name' => 'Checkup', 'quantity' => 1, 'unit_price' => 900]]])
        ->assertJsonValidationErrors([$field]);
})->with(['package' => ['package', 'items.0.lab_package_id'], 'accessory' => ['accessory', 'items.0.kind']]);

it('keeps each pathology page and action to the staff who may use it', function (OrgRole $role, bool $enters, bool $releases, bool $setsUp): void {
    $order = pathologyBill($this)->labOrders()->sole();
    pathologyResults($this, $order, 'submit')->assertSessionHasNoErrors();
    $this->actingAs(pathologyStaff($this, $role));

    $status = fn (bool $allowed): int => $allowed ? 200 : 403;
    foreach (["/org/lab/bills/{$order->patient_bill_id}", "/org/lab/{$order->id}/results", "/org/lab/{$order->id}/print"] as $path) {
        $this->get($path)->assertStatus($status($enters));
    }
    foreach (['/org/lab/setup/tests/new', "/org/lab/setup/tests/{$this->cbc->id}", '/org/lab/setup/library', '/org/lab/setup/packages', '/org/lab/setup/accessories', '/org/lab/setup/print'] as $path) {
        $this->get($path)->assertStatus($status($setsUp));
    }

    $release = pathologyResults($this, $order, 'release');
    $releases ? $release->assertSessionHasNoErrors() : $release->assertForbidden();
    $correct = $this->post("/org/lab/{$order->id}/results/correct", ['reason' => 'Wrong tube']);
    $releases ? $correct->assertSessionHasNoErrors() : $correct->assertForbidden();
})->with([
    'manager' => [OrgRole::Manager, true, true, true],
    'lab staff' => [OrgRole::Lab, true, false, false],
    'front desk' => [OrgRole::Reception, true, false, false],
    'viewer' => [OrgRole::Viewer, false, false, false],
]);

it('hides the reports and the setup of another diagnostic centre', function (): void {
    $order = releasedOrder($this);
    $accessory = LabAccessory::query()->create(['organization_id' => $this->organization->id, 'name' => 'Tube', 'price' => 20]);
    $package = LabPackage::query()->create(['organization_id' => $this->organization->id, 'name' => 'Checkup', 'price' => 900]);
    $signatory = LabSignatory::query()->create(['organization_id' => $this->organization->id, 'name' => 'Dr. Real']);
    $stranger = User::factory()->role(UserRole::Organization)->create();
    Organization::factory()->type(OrganizationType::Diagnostic)->withOwner($stranger)->create();
    $this->actingAs($stranger);
    $priced = ['name' => 'Mine now', 'price' => 1, 'is_active' => true];

    foreach (["/org/lab/bills/{$order->patient_bill_id}", "/org/lab/bills/{$order->patient_bill_id}/print", "/org/lab/{$order->id}/results", "/org/lab/{$order->id}/print", "/org/lab/setup/tests/{$this->cbc->id}"] as $path) {
        $this->get($path)->assertNotFound();
    }
    pathologyResults($this, $order, 'draft')->assertNotFound();
    $this->post("/org/lab/{$order->id}/results/correct", ['reason' => 'Not mine'])->assertNotFound();
    $this->delete("/org/lab/{$order->id}/results")->assertNotFound();
    $this->putJson("/org/lab/setup/tests/{$this->cbc->id}", [...$priced, 'report_kind' => 'file'])->assertNotFound();
    $this->putJson("/org/lab/setup/accessories/{$accessory->id}", $priced)->assertNotFound();
    $this->post("/org/lab/setup/signatories/{$signatory->id}", ['name' => 'Dr. Fake', 'is_active' => true])->assertNotFound();
    $this->putJson("/org/lab/setup/packages/{$package->id}", [...$priced, 'test_ids' => [$this->cbc->id]])->assertJsonValidationErrors('test_ids');
    $this->postJson('/org/lab/setup/tests', [...$priced, 'report_kind' => 'file', 'accessory_ids' => [$accessory->id]])->assertJsonValidationErrors('accessory_ids');
    $this->getJson('/org/bills/patients?q=Rahela')->assertExactJson([]);

    expect($order->fresh()->report->status)->toBe(LabReportStatus::Released)->and($signatory->fresh()->name)->toBe('Dr. Real');
});

it('bills a package at its own price and orders every test in it', function (): void {
    $esr = LabTest::query()->create(['organization_id' => $this->organization->id, 'name' => 'ESR', 'price' => 150, 'report_hours' => 48]);
    $package = LabPackage::query()->create(['organization_id' => $this->organization->id, 'name' => 'Blood checkup', 'price' => 450]);
    $package->tests()->attach([$this->cbc->id, $esr->id]);
    $this->travelTo('2027-01-05 10:00');

    $bill = pathologyBill($this, ['doctor_id' => null, 'referred_by' => 'Dr. Outside', 'note' => 'Fasting', 'items' => [
        ['kind' => 'package', 'lab_package_id' => $package->id, 'name' => 'Cheap', 'quantity' => 9, 'unit_price' => 1],
        ['kind' => 'accessory', 'name' => 'EDTA tube', 'quantity' => 2, 'unit_price' => 20],
    ]]);

    expect($bill->total)->toBe(490.0)
        ->and($bill->only(['referred_by', 'note']))->toBe(['referred_by' => 'Dr. Outside', 'note' => 'Fasting'])
        ->and($bill->delivery_at->format('Y-m-d H:i'))->toBe('2027-01-07 10:00')
        ->and($bill->labOrders()->pluck('name')->sort()->values()->all())->toBe(['CBC', 'ESR']);
    $this->get("/org/bills/{$bill->id}")->assertInertia(fn (Assert $page) => $page->where('bill.items.0.kind', 'package')->has('bill.items.0.tests', 2)->where('bill.items.1.kind', 'accessory'));
    $this->get("/org/bills/{$bill->id}/receipt?paper=a4")->assertOk()->assertSee(['Billing invoice', 'Blood checkup', 'Dr. Outside', '490.00'], false);
});

it('refuses a package with a test that is on the bill already or switched off', function (bool $off): void {
    $package = LabPackage::query()->create(['organization_id' => $this->organization->id, 'name' => 'Blood checkup', 'price' => 300]);
    $package->tests()->attach($this->cbc);
    $items = [['kind' => 'package', 'lab_package_id' => $package->id, 'name' => 'Blood checkup', 'quantity' => 1, 'unit_price' => 300]];
    $off ? $this->cbc->update(['is_active' => false]) : array_unshift($items, ['kind' => 'lab', 'lab_test_id' => $this->cbc->id, 'name' => 'CBC', 'quantity' => 1, 'unit_price' => 400]);

    $this->postJson('/org/bills', ['request_key' => (string) Str::uuid(), 'patient_name' => 'Rahela', 'items' => $items])
        ->assertJsonValidationErrors($off ? ['items.0.lab_package_id'] : ['items.1.name' => 'twice']);
    expect(PatientBill::query()->exists())->toBeFalse();
})->with(['on the bill' => false, 'switched off' => true]);

it('finds a returning patient once by name or phone', function (): void {
    pathologyBill($this);
    pathologyBill($this);

    $this->getJson('/org/bills/patients?q=1711111111')->assertExactJson([['name' => 'Rahela Khatun', 'phone' => PatientBill::query()->first()->patient_phone, 'age' => '35 years', 'gender' => 'female']]);
    $this->getJson('/org/bills/patients?q=Nobody')->assertExactJson([]);
});

it('takes a report from the sample to the patient, the doctor and the paper', function (): void {
    $signatory = LabSignatory::query()->create(['organization_id' => $this->organization->id, 'name' => 'Dr. Path Ologist', 'designation' => 'Consultant', 'qualification' => 'MBBS, MD']);
    $bill = pathologyBill($this);
    $order = $bill->labOrders()->sole();
    $lab = pathologyStaff($this, OrgRole::Lab);

    $this->actingAs($lab)->post("/org/lab/bills/{$bill->id}/collect")->assertSessionHasNoErrors();
    expect($order->fresh()->status)->toBe(LabOrderStatus::Collected);
    pathologyResults($this, $order, 'submit')->assertSessionHasNoErrors();
    $this->withSession([EnsurePatientSession::KEY => '01711111111'])->get("/patient/reports/{$order->id}")->assertNotFound();
    $this->get("/org/lab/{$order->id}/print")->assertOk()->assertSee('NOT RELEASED YET');

    $this->actingAs($this->owner);
    pathologyResults($this, $order, 'release', ['signatory_ids' => [$signatory->id]])->assertSessionHasNoErrors();

    $report = $order->fresh()->report;
    expect($order->fresh()->status)->toBe(LabOrderStatus::Ready)
        ->and($report->entered_by)->toBe($lab->id)
        ->and($report->released_by)->toBe($this->owner->id)
        ->and(array_column($report->results, 'flag'))->toBe(['low', 'normal']);

    $this->get('/patient/reports')->assertInertia(fn (Assert $page) => $page->has('reports', 1)->where('reports.0.name', 'CBC'));
    $this->get("/patient/reports/{$order->id}")->assertOk()->assertSee(['Precision Diagnostic', 'Rahela Khatun', '9.8 (Low)', '12 - 15.5', 'Dr. Path Ologist'], false)->assertDontSee('NOT RELEASED YET');
    $this->get("/org/lab/bills/{$bill->id}/print")->assertOk()->assertSee('9.8 (Low)', false);
    $this->actingAs($this->doctorUser)->get("/dashboard/lab-reports/{$order->id}")->assertOk()->assertSee('9.8 (Low)', false);
    expect($order->fresh()->doctor_seen_at)->not->toBeNull();
});

it('marks a result against the range of the patient', function (string $value, ?string $gender, ?string $reference, ?string $flag): void {
    $order = pathologyBill($this, ['patient_gender' => $gender])->labOrders()->sole();
    $row = ['parameter_id' => $this->haemoglobin->id, 'value' => $value, ...($reference === null ? [] : ['reference' => $reference])];

    pathologyResults($this, $order, 'draft', ['results' => [$row]])->assertSessionHasNoErrors();

    expect($order->report()->sole()->results[0]['flag'])->toBe($flag);
})->with([
    'woman in range' => ['12.5', 'female', null, 'normal'],
    'man below range' => ['12.5', 'male', null, 'low'],
    'above range' => ['18', 'male', null, 'high'],
    'edge of the range' => ['17', 'male', null, 'normal'],
    'gender unknown' => ['12.5', null, null, null],
    'range changed for a child' => ['11.5', 'male', '11 - 14', 'normal'],
    'range that is not numbers' => ['11.5', 'male', 'See note', null],
    'below what the machine reads' => ['<5', 'male', null, 'low'],
    'above what the machine reads' => ['>20', 'male', null, 'high'],
]);

it('keeps the flag a person chose', function (): void {
    $order = pathologyBill($this)->labOrders()->sole();

    pathologyResults($this, $order, 'draft', ['results' => [['parameter_id' => $this->haemoglobin->id, 'value' => '9.8', 'flag' => 'normal']]])->assertSessionHasNoErrors();

    expect($order->report()->sole()->results[0]['flag'])->toBe('normal');
    $this->get("/org/lab/{$order->id}/results")->assertInertia(fn (Assert $page) => $page->where('rows.0.flag', 'normal')->where('rows.1.flag', 'auto'));
});

it('refuses results that cannot be right', function (array $overrides, string $field): void {
    $order = pathologyBill($this)->labOrders()->sole();
    $overrides = array_map(fn ($value) => $value instanceof Closure ? $value->call($this) : $value, $overrides);

    pathologyResults($this, $order, 'release', $overrides)->assertSessionHasErrors($field);

    expect($order->fresh()->status)->toBe(LabOrderStatus::Ordered)->and(LabReport::query()->exists())->toBeFalse();
})->with([
    'words for a number' => [['results' => fn () => [['parameter_id' => $this->haemoglobin->id, 'value' => 'nine']]], 'results.0.value'],
    'nothing typed' => [['results' => []], 'report'],
    'somebody else saved first' => [['version' => 4], 'version'],
    'signature of nobody here' => [['signatory_ids' => [999]], 'signatory_ids'],
]);

it('sends a report back to the lab with a reason', function (): void {
    $order = pathologyBill($this)->labOrders()->sole();
    pathologyResults($this, $order, 'submit');

    $this->post("/org/lab/{$order->id}/results/return", ['version' => 1, 'reason' => 'Repeat the count'])->assertSessionHasNoErrors();

    expect($order->report()->sole()->only(['status', 'returned_reason']))->toBe(['status' => LabReportStatus::Draft, 'returned_reason' => 'Repeat the count']);
});

it('takes a released report away from the patient while it is corrected and keeps the old one on record', function (): void {
    $order = releasedOrder($this);
    pathologyResults($this, $order, 'draft')->assertSessionHasErrors('report');

    $this->post("/org/lab/{$order->id}/results/correct", ['reason' => 'Wrong patient tube'])->assertSessionHasNoErrors();

    $this->withSession([EnsurePatientSession::KEY => '01711111111'])->get("/patient/reports/{$order->id}")->assertNotFound();
    $this->actingAs($this->doctorUser)->get("/dashboard/lab-reports/{$order->id}")->assertNotFound();
    $this->actingAs($this->owner);
    pathologyResults($this, $order, 'release', ['results' => [['parameter_id' => $this->haemoglobin->id, 'value' => '13.1']]])->assertSessionHasNoErrors();

    $report = $order->report()->sole();
    expect($report->corrections[0]['reason'])->toBe('Wrong patient tube')
        ->and($report->corrections[0]['by'])->toBe('Olive Owner')
        ->and($report->corrections[0]['results'][0]['value'])->toBe('9.8');
    $this->get("/patient/reports/{$order->id}")->assertOk()->assertSee('Corrected report')->assertSee('13.1')->assertDontSee('9.8');
    $this->delete("/org/lab/{$order->id}/results")->assertSessionHasErrors('report');
});

it('does not mix typed results and an uploaded file on one test', function (): void {
    $order = pathologyBill($this)->labOrders()->sole();
    $file = fn (): array => ['report' => UploadedFile::fake()->createWithContent('report.pdf', '%PDF-1.4')];
    pathologyResults($this, $order, 'draft')->assertSessionHasNoErrors();

    $this->post("/org/lab/{$order->id}/report", $file())->assertSessionHasErrors('report');
    $this->patch("/org/lab/{$order->id}/status", ['status' => 'ordered'])->assertSessionHasErrors('status');
    expect(Storage::disk('local')->allFiles('lab'))->toBe([]);

    $this->delete("/org/lab/{$order->id}/results")->assertSessionHasNoErrors();
    $this->post("/org/lab/{$order->id}/report", $file())->assertSessionHasNoErrors();
    pathologyResults($this, $order, 'draft')->assertSessionHasErrors('report');
});

it('writes a report in words from the template of the test', function (): void {
    $this->cbc->update(['name' => 'X-ray Chest', 'report_kind' => 'text', 'findings_template' => 'Lung fields: Clear.']);
    $order = pathologyBill($this)->labOrders()->sole();

    $this->get("/org/lab/{$order->id}/results")->assertInertia(fn (Assert $page) => $page->where('report.kind', 'text')->where('report.findings', 'Lung fields: Clear.'));
    pathologyResults($this, $order, 'release', ['findings' => ' '])->assertSessionHasErrors('report');
    pathologyResults($this, $order, 'release', ['findings' => '<script>alert(1)</script>', 'impression' => 'Normal study'])->assertSessionHasNoErrors();

    $this->get("/org/lab/{$order->id}/print")->assertOk()->assertSee('&lt;script&gt;alert(1)', false)->assertDontSee('<script>alert(1)', false)->assertSee('Normal study');
});

it('keeps a released report as it was when the test, the signature or the bill changes', function (): void {
    $signatory = LabSignatory::query()->create(['organization_id' => $this->organization->id, 'name' => 'Dr. First']);
    $bill = pathologyBill($this);
    $order = $bill->labOrders()->sole();
    pathologyResults($this, $order, 'release', ['signatory_ids' => [$signatory->id]])->assertSessionHasNoErrors();

    $signatory->update(['name' => 'Dr. Second']);
    LabTestParameter::query()->whereKey($this->haemoglobin->id)->delete();
    $this->get("/org/lab/{$order->id}/print")->assertSee(['Haemoglobin', 'Dr. First'], false)->assertDontSee('Dr. Second');

    $bill->update(['cancelled_at' => now()]);
    $this->withSession([EnsurePatientSession::KEY => '01711111111'])->get("/patient/reports/{$order->id}")->assertNotFound();
    $this->get("/org/lab/{$order->id}/print")->assertNotFound();
});

it('saves a test with its result lines and keeps the id of a line that stays', function (): void {
    $accessory = LabAccessory::query()->create(['organization_id' => $this->organization->id, 'name' => 'EDTA tube', 'price' => 20]);

    $this->putJson("/org/lab/setup/tests/{$this->cbc->id}", [
        'name' => 'CBC', 'price' => 450, 'is_active' => true, 'code' => 'H01', 'department' => 'haematology', 'sample' => 'Blood', 'report_kind' => 'values', 'accessory_ids' => [$accessory->id],
        'parameters' => [
            ['name' => 'Platelets', 'kind' => 'number', 'low' => 150, 'high' => 400, 'normal_text' => 'ignored'],
            ['id' => $this->haemoglobin->id, 'name' => 'Hb', 'kind' => 'number', 'low' => 13, 'high' => 17],
        ],
    ])->assertOk();

    expect($this->cbc->fresh()->only(['price', 'code']))->toBe(['price' => 450.0, 'code' => 'H01'])
        ->and($this->cbc->parameters()->pluck('name')->all())->toBe(['Platelets', 'Hb'])
        ->and($this->cbc->parameters()->pluck('normal_text')->filter()->all())->toBe([])
        ->and($this->haemoglobin->fresh()->name)->toBe('Hb')
        ->and($this->film->fresh())->toBeNull();
    $this->get('/org/bills/new')->assertInertia(fn (Assert $page) => $page->where('pathology.accessories.0.items.0.name', 'EDTA tube')->where('pathology.departments.0.value', 'haematology'));
});

it('adds tests from the ready list once and leaves a test that is already set up alone', function (): void {
    $this->cbc->update(['name' => 'CBC (Complete Blood Count)']);
    $chosen = ['tests' => [['key' => 'lipid', 'price' => 1200], ['key' => 'cbc', 'price' => 1]]];

    $this->postJson('/org/lab/setup/library', $chosen)->assertOk()->assertJson(['added' => 1]);
    $this->postJson('/org/lab/setup/library', $chosen)->assertOk()->assertJson(['added' => 0]);

    expect(LabTest::query()->where('name', 'Lipid Profile')->sole()->parameters()->count())->toBe(6)
        ->and($this->cbc->fresh()->price)->toBe(400.0);
    $this->postJson('/org/lab/setup/library', ['tests' => [['key' => 'no-such-test', 'price' => 5]]])->assertJsonValidationErrors('tests.0.key');
});

it('can add every test of the ready list', function (): void {
    $keys = array_keys(LabTestLibrary::all());

    $this->postJson('/org/lab/setup/library', ['tests' => array_map(fn (string $key): array => ['key' => $key, 'price' => 100], $keys)])->assertOk()->assertJson(['added' => count($keys)]);
});

it('leaves room for a printed pad when the lab asks for it, but not for the patient', function (): void {
    $order = releasedOrder($this);
    $this->put('/org/lab/setup/print', ['show_letterhead' => false, 'top_space' => 55, 'bottom_space' => 25, 'footer' => ''])->assertSessionHasNoErrors();

    $this->get("/org/lab/{$order->id}/print")->assertSee('height: 55mm', false)->assertDontSee('Precision Diagnostic');
    $this->withSession([EnsurePatientSession::KEY => '01711111111'])->get("/patient/reports/{$order->id}")->assertSee('Precision Diagnostic');
});

it('keeps signatures on the private disk', function (): void {
    $this->post('/org/lab/setup/signatories', ['name' => 'Dr. Path', 'is_active' => true, 'signature' => UploadedFile::fake()->image('sign.png', 300, 100)])->assertSessionHasNoErrors();
    Storage::disk('local')->assertExists(LabSignatory::query()->sole()->signature_path);

    $this->post('/org/lab/setup/signatories', ['name' => 'Dr. Path', 'is_active' => true, 'signature' => UploadedFile::fake()->create('sign.svg', 5, 'image/svg+xml')])->assertSessionHasErrors('signature');
});

it('shows a patient their bills with the reports, and never a bill of another phone', function (): void {
    $order = releasedOrder($this);
    PatientBill::query()->update(['note' => 'Rude patient']);
    $this->withSession([EnsurePatientSession::KEY => '01711111111']);

    $this->get('/patient/bills')->assertInertia(fn (Assert $page) => $page->component('Portal/Bills')->has('bills', 1)->where('bills.0.place', 'Precision Diagnostic'));
    $this->get("/patient/bills/{$order->patient_bill_id}")->assertInertia(fn (Assert $page) => $page->component('Portal/Bill')->where('bill.total', 400)->has('reports', 1)->missing('bill.note'));

    $this->withSession([EnsurePatientSession::KEY => '01999999999'])->get("/patient/bills/{$order->patient_bill_id}")->assertNotFound();
    $this->get('/patient/bills')->assertInertia(fn (Assert $page) => $page->has('bills', 0));
});

it('hides bills from before the patient deleted the account, and asks a visitor to log in', function (): void {
    $order = releasedOrder($this);
    $this->get('/patient/bills')->assertRedirect('/patient/login');

    $this->travel(1)->minutes();
    app(ClosedAccounts::class)->close('01711111111');
    $this->withSession([EnsurePatientSession::KEY => '01711111111'])->get("/patient/bills/{$order->patient_bill_id}")->assertNotFound();
});
