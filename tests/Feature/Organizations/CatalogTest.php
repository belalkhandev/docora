<?php

declare(strict_types=1);

use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Desktop\Models\SyncChange;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Organizations\Enums\MembershipStatus;
use App\Modules\Organizations\Enums\OrgRole;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationDoctor;
use App\Modules\Organizations\Models\OrganizationInvitation;
use App\Modules\Organizations\Models\OrganizationMember;
use App\Modules\Organizations\Services\OrganizationDirectory;
use App\Modules\Prescriptions\Models\Drug;
use App\Modules\Prescriptions\Models\DrugGeneric;
use App\Modules\Prescriptions\Support\RxDefaults;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Str;

beforeEach(function (): void {
    config(['b2b.enabled' => true]);
    $this->seed(CatalogSeeder::class);

    DrugGeneric::query()->insert([
        ['name' => 'Paracetamol', 'classes' => json_encode(['Analgesic']), 'sections' => '[]'],
        ['name' => 'Omeprazole', 'classes' => json_encode(['PPI']), 'sections' => '[]'],
    ]);
    Drug::query()->create(['brand' => 'Napa', 'generic' => 'Paracetamol', 'form' => 'Tab.', 'strength' => '500 mg', 'classes' => ['Analgesic'], 'is_sanitized' => true]);

    $this->owner = User::factory()->role(UserRole::Organization)->create();
    $this->organization = Organization::factory()->withOwner($this->owner)->create(['name' => 'Square Hospital', 'type' => 'hospital']);
});

function catalogDoctor(): array
{
    $user = User::factory()->create();
    $doctor = Doctor::factory()->create(['user_id' => $user->id, 'phone' => fake()->unique()->numerify('017########')]);
    Chamber::factory()->create(['doctor_id' => $doctor->id]);

    return [$user, $doctor];
}

function joinOrg(Organization $organization, Doctor $doctor, bool $catalog = true): OrganizationDoctor
{
    return OrganizationDoctor::query()->create([
        'organization_id' => $organization->id, 'doctor_id' => $doctor->id, 'status' => MembershipStatus::Active,
        'catalog_enabled' => $catalog, 'joined_at' => now(),
    ]);
}

function addOrgMedicine($test, User $owner, array $overrides = []): Drug
{
    $test->actingAs($owner)->post('/org/medicines', ['brand' => 'Sq-Pain', 'generic' => 'Paracetamol', 'form' => 'Tab.', 'strength' => '500 mg', 'price' => '2.5', ...$overrides])
        ->assertSessionHasNoErrors();

    return Drug::query()->whereNotNull('organization_id')->latest('id')->firstOrFail();
}

function rxSearch($test, User $user, string $q): array
{
    return $test->actingAs($user)->getJson('/dashboard/rx-api/drugs?q='.urlencode($q))->assertOk()->json('data');
}

/** Desktop calls authenticate by token; drop whoever actingAs() left signed in on the web guard. */
function asDevice($test): mixed
{
    app('auth')->forgetGuards();

    return $test;
}

function catalogDevice($test, User $user): array
{
    app('auth')->forgetGuards();
    $token = $test->postJson('/api/v1/desktop/login', [
        'email' => $user->email, 'password' => 'password',
        'device' => ['uid' => (string) Str::uuid(), 'name' => 'Clinic PC', 'platform' => 'linux', 'app_version' => '0.1.0'],
    ])->assertSuccessful()->json('data.token');

    return ['Authorization' => "Bearer {$token}"];
}

it('shows an org medicine to member doctors only, labelled with the org name', function (): void {
    [$member, $memberDoctor] = catalogDoctor();
    [$stranger] = catalogDoctor();
    joinOrg($this->organization, $memberDoctor);
    addOrgMedicine($this, $this->owner);

    $found = collect(rxSearch($this, $member, 'sq-pain'));
    expect($found->pluck('brand'))->toContain('Sq-Pain')
        ->and($found->firstWhere('brand', 'Sq-Pain'))->toMatchArray(['source' => 'org', 'org_name' => 'Square Hospital', 'generic' => 'Paracetamol']);

    expect(collect(rxSearch($this, $stranger, 'sq-pain'))->pluck('brand'))->not->toContain('Sq-Pain')
        ->and(collect(rxSearch($this, $member, 'napa'))->firstWhere('brand', 'Napa')['source'])->toBe('global');
});

it('hides the org catalog when the doctor turns it off, leaves, or the org is suspended', function (): void {
    [$member, $doctor] = catalogDoctor();
    joinOrg($this->organization, $doctor);
    addOrgMedicine($this, $this->owner);

    $this->actingAs($member)->put("/dashboard/organizations/{$this->organization->id}", ['show_on_org_page' => true, 'catalog_enabled' => false])->assertSessionHasNoErrors();
    expect(collect(rxSearch($this, $member, 'sq-pain'))->pluck('brand'))->not->toContain('Sq-Pain');

    $this->actingAs($member)->put("/dashboard/organizations/{$this->organization->id}", ['show_on_org_page' => true, 'catalog_enabled' => true]);
    expect(collect(rxSearch($this, $member, 'sq-pain'))->pluck('brand'))->toContain('Sq-Pain');

    $admin = User::factory()->role(UserRole::Admin)->create();
    $this->actingAs($admin)->patch("/admin/organizations/{$this->organization->id}/status", ['status' => 'suspended']);
    expect(collect(rxSearch($this, $member, 'sq-pain'))->pluck('brand'))->not->toContain('Sq-Pain');

    $this->actingAs($admin)->patch("/admin/organizations/{$this->organization->id}/status", ['status' => 'active']);
    $this->actingAs($member)->delete("/dashboard/organizations/{$this->organization->id}");
    expect(collect(rxSearch($this, $member, 'sq-pain'))->pluck('brand'))->not->toContain('Sq-Pain');
});

it('keeps an org medicine on old prescriptions after the doctor leaves', function (): void {
    [$member, $doctor] = catalogDoctor();
    joinOrg($this->organization, $doctor);
    $drug = addOrgMedicine($this, $this->owner);

    $this->actingAs($member);
    $patient = $this->postJson('/dashboard/rx-api/patients', ['name' => 'Rahela', 'gender' => 'female', 'date_of_birth' => '1990-05-10'])->json('data');
    $draft = $this->postJson('/dashboard/rx-api/prescriptions', ['patient_id' => $patient['id']])->json('data');
    $content = [...RxDefaults::content(), 'medicines' => [[
        'name' => 'Tab. Sq-Pain 500 mg', 'generic' => 'Paracetamol', 'form' => 'Tab.', 'note' => '', 'custom' => false,
        'steps' => [['frequency' => '1+0+1', 'instruction' => 'After meal', 'duration' => '5 days']],
    ]]];
    $this->putJson("/dashboard/rx-api/prescriptions/{$draft['id']}", [
        'content' => $content, 'date' => $draft['date'], 'lock_version' => $draft['lock_version'], 'chamber_id' => $draft['chamber_id'],
    ])->assertOk();

    expect(Drug::query()->where('doctor_id', $doctor->id)->exists())->toBeFalse('the org row should be used, not a new custom drug');

    $this->actingAs($member)->delete("/dashboard/organizations/{$this->organization->id}");
    $this->actingAs($this->owner)->patch("/org/medicines/{$drug->id}/active", ['active' => false]);

    $this->actingAs($member)->getJson("/dashboard/rx-api/prescriptions/{$draft['id']}")
        ->assertOk()
        ->assertJsonPath('data.content.medicines.0.name', 'Tab. Sq-Pain 500 mg');

    // Once prescribed, the name that prints is fixed.
    $this->actingAs($this->owner)->put("/org/medicines/{$drug->id}", ['brand' => 'Sq-Pain Plus', 'generic' => 'Paracetamol', 'form' => 'Tab.', 'strength' => '500 mg'])
        ->assertSessionHasErrors('brand');
    $this->actingAs($this->owner)->put("/org/medicines/{$drug->id}", ['brand' => 'Sq-Pain', 'generic' => 'Paracetamol', 'form' => 'Tab.', 'strength' => '500 mg', 'price' => '3'])
        ->assertSessionHasNoErrors();
});

it('brings the org catalog to a desktop set up before the doctor joined', function (): void {
    [$member, $doctor] = catalogDoctor();
    $headers = catalogDevice($this, $member);
    $drug = addOrgMedicine($this, $this->owner);
    $cursor = (int) asDevice($this)->getJson('/api/v1/desktop/sync/pull?cursor=0', $headers)->json('data.cursor');

    // Joining through the real invitation flow fans the catalog out to the doctor's log.
    $this->actingAs($this->owner)->post('/org/doctors/invitations', ['by' => 'bmdc', 'value' => $doctor->registration_number])->assertSessionHasNoErrors();
    $invitation = OrganizationInvitation::query()->sole();
    $this->actingAs($member)->post("/dashboard/organizations/invitations/{$invitation->id}/accept", ['show_on_org_page' => true, 'catalog_enabled' => true, 'consent' => true]);

    $pulled = collect(asDevice($this)->getJson("/api/v1/desktop/sync/pull?cursor={$cursor}", $headers)->assertOk()->json('data.changes'))->where('type', 'drug')->values();
    expect($pulled)->toHaveCount(1)
        ->and($pulled[0]['uuid'])->toBe($drug->uuid)
        ->and($pulled[0]['operation'])->toBe('upsert')
        ->and($pulled[0]['data']['brand'])->toBe('Sq-Pain')
        ->and($pulled[0]['data']['organization_id'])->toBe($this->organization->id);
    $cursor = (int) asDevice($this)->getJson("/api/v1/desktop/sync/pull?cursor={$cursor}", $headers)->json('data.cursor');

    // An edit reaches the device, deactivation and leaving hide it.
    $this->actingAs($this->owner)->put("/org/medicines/{$drug->id}", ['brand' => 'Sq-Pain', 'generic' => 'Paracetamol', 'form' => 'Tab.', 'strength' => '500 mg', 'price' => '9']);
    $changes = collect(asDevice($this)->getJson("/api/v1/desktop/sync/pull?cursor={$cursor}", $headers)->json('data.changes'));
    expect($changes->firstWhere('type', 'drug')['data']['price'])->toBe('9.00');

    $this->actingAs($member)->delete("/dashboard/organizations/{$this->organization->id}");
    $last = SyncChange::query()->where('doctor_id', $doctor->id)->where('syncable_type', 'drug')->latest('id')->first();
    expect($last->operation)->toBe('delete');

    // Devices cannot push drugs.
    $result = asDevice($this)->postJson('/api/v1/desktop/sync/push', ['changes' => [['type' => 'drug', 'uuid' => $drug->uuid, 'operation' => 'upsert', 'data' => ['brand' => 'X']]]], $headers)
        ->assertOk()->json('data.results.0');
    expect($result['status'])->toBe('rejected');
});

it('includes org medicines in a new desktop bootstrap for members only', function (): void {
    [$member, $doctor] = catalogDoctor();
    [$stranger] = catalogDoctor();
    joinOrg($this->organization, $doctor);
    $drug = addOrgMedicine($this, $this->owner);
    $hidden = addOrgMedicine($this, $this->owner, ['brand' => 'Sq-Old']);
    $this->actingAs($this->owner)->patch("/org/medicines/{$hidden->id}/active", ['active' => false]);

    $ids = fn (User $user) => collect(asDevice($this)->getJson('/api/v1/desktop/bootstrap/drugs?limit=500', catalogDevice($this, $user))->assertOk()->json('data.rows'))->pluck('id');

    expect($ids($member))->toContain($drug->id)->not->toContain($hidden->id)
        ->and($ids($stranger))->not->toContain($drug->id);
});

it('imports a CSV with a preview, and importing it twice adds no duplicates', function (): void {
    [$member, $doctor] = catalogDoctor();
    joinOrg($this->organization, $doctor);
    $csv = "\u{FEFF}Brand,Generic,Form,Strength,Pack,Price\nSq-Pain,paracetamol,Tab.,500 mg,10x10,2.5\nSq-Zole,Omeprazole,Cap.,20 mg,,6\nSq-Zole,Omeprazole,Cap.,20 mg,,6\nBad,Unknownium,Tab.,1 mg,,x\n";

    $preview = $this->actingAs($this->owner)->postJson('/org/medicines/import/preview', ['csv' => $csv])->assertOk()->json('data');
    expect($preview['counts'])->toBe(['new' => 2, 'update' => 0, 'error' => 1, 'duplicate' => 1])
        ->and(collect($preview['rows'])->firstWhere('status', 'error')['errors'])->toHaveCount(2)
        ->and(Drug::query()->whereNotNull('organization_id')->count())->toBe(0);

    $this->actingAs($this->owner)->post('/org/medicines/import', ['token' => $preview['token']])->assertSessionHasNoErrors();
    expect(Drug::query()->where('organization_id', $this->organization->id)->count())->toBe(2)
        ->and(Drug::query()->where('brand', 'Sq-Pain')->value('generic'))->toBe('Paracetamol')
        ->and(SyncChange::query()->where('doctor_id', $doctor->id)->where('syncable_type', 'drug')->count())->toBe(2);

    $again = $this->actingAs($this->owner)->postJson('/org/medicines/import/preview', ['csv' => $csv])->json('data');
    expect($again['counts']['update'])->toBe(2);
    $this->actingAs($this->owner)->post('/org/medicines/import', ['token' => $again['token']]);
    expect(Drug::query()->where('organization_id', $this->organization->id)->count())->toBe(2);

    // A used token cannot be replayed.
    $this->actingAs($this->owner)->post('/org/medicines/import', ['token' => $again['token']]);
    expect(Drug::query()->where('organization_id', $this->organization->id)->count())->toBe(2);

    $this->actingAs($this->owner)->postJson('/org/medicines/import/preview', ['csv' => "name,price\nX,1"])->assertJsonValidationErrors('csv');
});

it('blocks duplicate medicines and generics that are not in the list', function (): void {
    addOrgMedicine($this, $this->owner);
    $this->actingAs($this->owner)->post('/org/medicines', ['brand' => 'Sq-Pain', 'generic' => 'Paracetamol', 'form' => 'Tab.', 'strength' => '500 mg'])->assertSessionHasErrors('brand');
    $this->actingAs($this->owner)->post('/org/medicines', ['brand' => 'Sq-New', 'generic' => 'Made Up', 'form' => 'Tab.'])->assertSessionHasErrors('generic');

    // The owner key really blocks duplicate global rows now; NULL doctor_id no longer slips through.
    expect(fn () => Drug::query()->create(['brand' => 'Napa', 'generic' => 'Paracetamol', 'form' => 'Tab.', 'strength' => '500 mg', 'classes' => []]))
        ->toThrow(UniqueConstraintViolationException::class);
});

it('limits the medicines page to catalog roles and medicine-keeping types', function (): void {
    $viewer = User::factory()->role(UserRole::Organization)->create();
    OrganizationMember::query()->create(['organization_id' => $this->organization->id, 'user_id' => $viewer->id, 'role' => OrgRole::Viewer]);
    $catalog = User::factory()->role(UserRole::Organization)->create();
    OrganizationMember::query()->create(['organization_id' => $this->organization->id, 'user_id' => $catalog->id, 'role' => OrgRole::Catalog]);

    $this->actingAs($viewer)->get('/org/medicines')->assertOk();
    $this->actingAs($viewer)->post('/org/medicines', [])->assertForbidden();
    $this->actingAs($catalog)->post('/org/medicines', ['brand' => 'Sq-Cat', 'generic' => 'Paracetamol', 'form' => 'Tab.'])->assertSessionHasNoErrors();
    $this->actingAs($catalog)->getJson('/org/medicines/generics?q=para')->assertOk()->assertJsonPath('data.0', 'Paracetamol');

    $labOwner = User::factory()->role(UserRole::Organization)->create();
    Organization::factory()->withOwner($labOwner)->create(['type' => 'diagnostic']);
    $this->actingAs($labOwner)->get('/org/medicines')->assertNotFound();
});

it('puts a hospital brand first on a tie but never a pharma brand', function (): void {
    [$member, $memberDoctor] = catalogDoctor();
    joinOrg($this->organization, $memberDoctor);

    foreach (['Aaa', 'Chosen'] as $brand) {
        Drug::query()->create(['brand' => $brand, 'generic' => 'Paracetamol', 'form' => 'Tablet', 'strength' => '777 mg', 'classes' => []]);
    }

    addOrgMedicine($this, $this->owner, ['brand' => 'Zzz', 'form' => 'Tablet', 'strength' => '777 mg']);

    $search = fn (): array => array_column(rxSearch($this, $member, '777'), 'brand');
    $similar = fn (): array => $this->actingAs($member)
        ->getJson('/dashboard/rx-api/drugs/alternatives?'.http_build_query(['name' => 'Tablet Chosen 777 mg']))
        ->assertOk()
        ->json('data.items.*.brand');

    expect($search()[0])->toBe('Zzz')->and($similar())->toBe(['Zzz', 'Aaa']);

    $this->organization->update(['type' => 'pharma']);
    app(OrganizationDirectory::class)->forget($memberDoctor->id);

    expect($search()[0])->toBe('Aaa')->and($search())->toContain('Zzz')->and($similar())->toBe(['Aaa', 'Zzz']);
});
