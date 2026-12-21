<?php

declare(strict_types=1);

use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Organizations\Enums\MembershipStatus;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationDoctor;
use App\Modules\Prescriptions\Enums\CatalogKind;
use App\Modules\Prescriptions\Models\Catalog\Investigation;
use App\Modules\Prescriptions\Models\Drug;
use App\Modules\Prescriptions\Models\DrugGeneric;
use App\Modules\Prescriptions\Models\Patient;
use App\Modules\Prescriptions\Models\Prescription;
use App\Modules\Prescriptions\Repositories\CatalogRepository;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;

beforeEach(function (): void {
    $this->seed(CatalogSeeder::class);
    DrugGeneric::query()->insert([['name' => 'Paracetamol', 'classes' => json_encode(['Analgesic']), 'sections' => '[]']]);

    $this->admin = User::factory()->role(UserRole::Admin)->create();
    $this->owner = User::factory()->role(UserRole::Organization)->create();
    $this->organization = Organization::factory()->withOwner($this->owner)->create(['type' => 'hospital']);
    $this->doctor = Doctor::factory()->create(['user_id' => User::factory()->create()->id]);
});

function investigationNames(int $doctorId): array
{
    return app(CatalogRepository::class)->search(CatalogKind::Investigation, $doctorId, 'Zeta', 20);
}

function writtenPrescription(Doctor $doctor): Prescription
{
    $patient = Patient::query()->create(['name' => 'Rahela', 'gender' => 'female', 'phone' => fake()->unique()->numerify('017########')]);

    return Prescription::query()->create(['doctor_id' => $doctor->id, 'patient_id' => $patient->id, 'date' => today()]);
}

function useInvestigation(Investigation $item, Doctor $doctor): void
{
    $prescription = writtenPrescription($doctor);
    DB::table('prescription_investigations')->insert(['prescription_id' => $prescription->id, 'investigation_id' => $item->id, 'position' => 0]);
}

it('lets an administrator add, edit and delete an item every doctor sees', function (): void {
    $this->actingAs($this->admin)->post('/admin/catalog/investigation', ['en' => 'Zeta scan', 'bn' => null])->assertSessionHasNoErrors();
    $item = Investigation::query()->where('en', 'Zeta scan')->sole();
    expect(investigationNames($this->doctor->id))->toBe(['Zeta scan']);

    $this->put("/admin/catalog/investigation/{$item->id}", ['en' => 'Zeta scan', 'bn' => 'জেটা স্ক্যান'])->assertSessionHasNoErrors();
    expect($item->refresh()->bn)->toBe('জেটা স্ক্যান');

    $this->post('/admin/catalog/investigation', ['en' => 'zeta scan'])->assertSessionHasErrors('en');
    $this->delete("/admin/catalog/investigation/{$item->id}")->assertSessionHasNoErrors();
    expect(Investigation::query()->whereKey($item->id)->exists())->toBeFalse();
});

it('never deletes or renames an item a doctor has used', function (): void {
    $item = Investigation::query()->create(['en' => 'Zeta scan']);
    useInvestigation($item, $this->doctor);

    $this->actingAs($this->admin)->delete("/admin/catalog/investigation/{$item->id}")->assertSessionHasErrors('item');
    $this->put("/admin/catalog/investigation/{$item->id}", ['en' => 'Other scan'])->assertSessionHasErrors('en');
    expect($item->refresh()->en)->toBe('Zeta scan');
});

it('shows an organization only what it added, and its member doctors see it', function (): void {
    OrganizationDoctor::query()->create(['organization_id' => $this->organization->id, 'doctor_id' => $this->doctor->id, 'status' => MembershipStatus::Active, 'catalog_enabled' => true, 'joined_at' => now()]);
    $stranger = Doctor::factory()->create(['user_id' => User::factory()->create()->id]);
    $global = Investigation::query()->create(['en' => 'Zeta global']);

    $this->actingAs($this->owner)->post('/org/catalog/investigation', ['en' => 'Zeta ours'])->assertSessionHasNoErrors();
    $this->get('/org/catalog/investigation?search=Zeta')->assertInertia(fn (AssertableInertia $page) => $page->has('items.data', 1)->where('items.data.0.en', 'Zeta ours'));
    $this->put("/org/catalog/investigation/{$global->id}", ['en' => 'Hijack'])->assertNotFound();
    $this->delete("/org/catalog/investigation/{$global->id}")->assertNotFound();

    expect(investigationNames($this->doctor->id))->toEqualCanonicalizing(['Zeta ours', 'Zeta global'])
        ->and(investigationNames($stranger->id))->toBe(['Zeta global']);
});

it('lets an administrator see every item and open one to all doctors', function (): void {
    $mine = Investigation::query()->create(['en' => 'Zeta mine', 'doctor_id' => $this->doctor->id]);
    $theirs = Investigation::query()->create(['en' => 'Zeta theirs', 'organization_id' => $this->organization->id]);
    $stranger = Doctor::factory()->create(['user_id' => User::factory()->create()->id]);

    $this->actingAs($this->admin)->get('/admin/catalog/investigation?search=Zeta')->assertInertia(fn (AssertableInertia $page) => $page
        ->has('items.data', 2)
        ->where('items.data.0.owner', ['type' => 'doctor', 'name' => $this->doctor->fullName(), 'for_everyone' => false])
        ->where('items.data.1.owner', ['type' => 'organization', 'name' => $this->organization->name, 'for_everyone' => false]));
    expect(investigationNames($stranger->id))->toBe([]);

    $this->post("/admin/catalog/investigation/{$mine->id}/everyone")->assertSessionHasNoErrors();
    $this->post("/admin/catalog/investigation/{$theirs->id}/everyone")->assertSessionHasNoErrors();
    expect(investigationNames($stranger->id))->toEqualCanonicalizing(['Zeta mine', 'Zeta theirs']);

    $this->actingAs($this->owner)->get('/org/catalog/investigation?search=Zeta')->assertInertia(fn (AssertableInertia $page) => $page->has('items.data', 1)->where('items.data.0.owner.for_everyone', true));
    $this->put("/org/catalog/investigation/{$theirs->id}", ['en' => 'Changed'])->assertNotFound();
    $this->post("/admin/catalog/investigation/{$theirs->id}/everyone")->assertForbidden();
});

it('refuses to open an item when everyone already has one with that name', function (): void {
    Investigation::query()->create(['en' => 'Zeta scan']);
    $mine = Investigation::query()->create(['en' => 'Zeta scan', 'doctor_id' => $this->doctor->id]);

    $this->actingAs($this->admin)->post("/admin/catalog/investigation/{$mine->id}/everyone")->assertSessionHasErrors('item');
    expect($mine->refresh()->doctor_id)->toBe($this->doctor->id);
});

it('manages medicines and keeps prescribed ones', function (): void {
    $values = ['brand' => 'Zetamol', 'generic' => 'Paracetamol', 'form' => 'Tab.', 'strength' => '500 mg'];
    $this->actingAs($this->admin)->post('/admin/medicines', $values)->assertSessionHasNoErrors();
    $drug = Drug::query()->where('brand', 'Zetamol')->sole();
    expect($drug->isForEveryone())->toBeTrue()->and($drug->classes)->toBe(['Analgesic']);

    $this->post('/admin/medicines', $values)->assertSessionHasErrors('brand');

    $prescription = writtenPrescription($this->doctor);
    DB::table('prescription_medicines')->insert(['prescription_id' => $prescription->id, 'drug_id' => $drug->id, 'position' => 0]);

    $this->delete("/admin/medicines/{$drug->id}")->assertSessionHasErrors('item');
    $this->put("/admin/medicines/{$drug->id}", [...$values, 'brand' => 'Renamed'])->assertSessionHasErrors('brand');
    $this->put("/admin/medicines/{$drug->id}", [...$values, 'price' => '3'])->assertSessionHasNoErrors();
});

it('opens a prescribed medicine under a corrected name without touching the old prescription', function (): void {
    $typed = Drug::query()->create(['brand' => 'zetamol 500', 'generic' => '', 'form' => '', 'strength' => '', 'classes' => [], 'doctor_id' => $this->doctor->id]);
    $prescription = writtenPrescription($this->doctor);
    DB::table('prescription_medicines')->insert(['prescription_id' => $prescription->id, 'drug_id' => $typed->id, 'position' => 0]);

    $this->actingAs($this->admin)
        ->post("/admin/medicines/{$typed->id}/everyone", ['brand' => 'Zetamol', 'generic' => 'Paracetamol', 'form' => 'Tab.', 'strength' => '500 mg'])
        ->assertSessionHasNoErrors();

    $opened = Drug::query()->where('brand', 'Zetamol')->where('form', 'Tab.')->sole();
    expect($typed->refresh()->brand)->toBe('zetamol 500')->and($typed->doctor_id)->toBe($this->doctor->id)
        ->and($opened->isForEveryone())->toBeTrue()->and($opened->added_by_doctor_id)->toBe($this->doctor->id);
});

it('manages generics with their indications', function (): void {
    $this->actingAs($this->admin)
        ->post('/admin/generics', ['name' => 'Zetaprofen', 'classes' => ['NSAID'], 'sections' => ['Indications' => '<p>Pain<script>alert(1)</script></p>']])
        ->assertSessionHasNoErrors();
    $generic = DrugGeneric::query()->where('name', 'Zetaprofen')->sole();
    expect($generic->sections['Indications'])->toContain('Pain')->not->toContain('script');

    Drug::query()->create(['brand' => 'Zeta', 'generic' => 'Zetaprofen', 'form' => 'Tab.', 'strength' => '', 'classes' => ['NSAID']]);
    $this->delete("/admin/generics/{$generic->id}")->assertSessionHasErrors('item');
    $this->put("/admin/generics/{$generic->id}", ['name' => 'Renamed', 'classes' => ['NSAID'], 'sections' => []])->assertSessionHasErrors('name');
});

it('keeps catalog management away from doctors', function (): void {
    $this->actingAs($this->doctor->user)->get('/admin/catalog')->assertForbidden();
    $this->actingAs($this->doctor->user)->post('/org/catalog/investigation', ['en' => 'Zeta'])->assertForbidden();
});
