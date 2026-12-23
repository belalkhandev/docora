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
use App\Modules\Prescriptions\Models\Prescription;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->seed(CatalogSeeder::class);
    $this->owner = User::factory()->role(UserRole::Organization)->create();
    $this->organization = Organization::factory()->withOwner($this->owner)->create(['name' => 'Square Hospital', 'type' => 'hospital', 'address' => 'Panthapath, Dhaka', 'phone' => '10616']);
});

function reportDoctor(Organization $organization, string $joined = '-3 months'): array
{
    $user = User::factory()->create();
    $doctor = Doctor::factory()->create(['user_id' => $user->id]);
    $chamber = Chamber::factory()->create(['doctor_id' => $doctor->id, 'name' => 'Square Chamber']);
    $membership = OrganizationDoctor::query()->create([
        'organization_id' => $organization->id, 'doctor_id' => $doctor->id, 'status' => MembershipStatus::Active,
        'joined_at' => now()->modify($joined)->startOfDay(),
    ]);

    return [$user, $doctor, $chamber, $membership];
}

function reportRx(Doctor $doctor, string $date, string $status = 'finalized'): void
{
    $patient = sharedPatient($doctor, ['code' => 'PT-'.Str::random(6), 'name' => 'Secret Patient', 'phone' => '01700000001', 'gender' => 'female']);
    Prescription::query()->create(['doctor_id' => $doctor->id, 'patient_id' => $patient->id, 'status' => $status, 'date' => $date, 'content' => []]);
}

/** Every key anywhere in the payload, so a patient field can never slip in. */
function payloadKeys(array $data): array
{
    $keys = [];
    $walk = function (array $node) use (&$walk, &$keys): void {
        foreach ($node as $key => $value) {
            if (is_string($key)) {
                $keys[$key] = true;
            }
            if (is_array($value)) {
                $walk($value);
            }
        }
    };
    $walk($data);

    return array_keys($keys);
}

it('reports counts by doctor and month and never a patient field', function (): void {
    [, $doctor, $chamber] = reportDoctor($this->organization);
    $thisMonth = now()->startOfMonth()->addDay()->toDateString();

    reportRx($doctor, $thisMonth);
    Prescription::query()->sole()->delete();
    reportRx($doctor, $thisMonth);
    reportRx($doctor, $thisMonth);
    reportRx($doctor, $thisMonth, 'voided');
    reportRx($doctor, $thisMonth, 'draft');
    reportRx($doctor, now()->subMonths(5)->toDateString()); // before the doctor joined: not counted
    Appointment::factory()->create(['chamber_id' => $chamber->id, 'date' => $thisMonth, 'serial' => 1]);
    Appointment::factory()->create(['chamber_id' => $chamber->id, 'date' => $thisMonth, 'serial' => 2, 'status' => 'cancelled']);

    // Another organization's doctor never shows up.
    reportDoctor(Organization::factory()->create());

    $report = null;
    $this->actingAs($this->owner)->get('/org/reports')->assertOk()->assertInertia(function (Assert $page) use (&$report): void {
        $page->component('Org/Reports/Index');
        $report = $page->toArray()['props']['report'];
    });

    $row = $report['doctors'][0];
    $current = collect($row['months'])->firstWhere('month', now()->format('Y-m'));
    expect($report['doctors'])->toHaveCount(1)
        ->and($current)->toBe(['month' => now()->format('Y-m'), 'prescriptions' => 2, 'appointments' => 1])
        ->and($row['prescriptions'])->toBe(2)
        ->and($report['summary']['doctors'])->toBe(1);

    $allowed = ['summary', 'doctors', 'seats', 'seats_used', 'catalog', 'months', 'doctor_id', 'name', 'specialty', 'joined_at', 'month', 'prescriptions', 'appointments'];
    expect(array_diff(payloadKeys($report), $allowed))->toBe([])
        ->and(json_encode($report))->not->toContain('Secret Patient')->not->toContain('01700000001');
});

it('shows pharma companies and catalog editors the summary only', function (): void {
    reportDoctor($this->organization);
    $catalog = User::factory()->role(UserRole::Organization)->create();
    OrganizationMember::query()->create(['organization_id' => $this->organization->id, 'user_id' => $catalog->id, 'role' => OrgRole::Catalog]);

    $this->actingAs($catalog)->get('/org/reports')->assertInertia(fn (Assert $page) => $page->where('report.doctors', null)->where('report.summary.doctors', 1));

    $this->organization->update(['type' => 'pharma']);
    $this->actingAs($this->owner)->get('/org/reports')->assertInertia(fn (Assert $page) => $page->where('report.doctors', null));
});

it('prints prescriptions on the organization letterhead at the chambers the doctor picks', function (): void {
    [$user, $doctor, $chamber] = reportDoctor($this->organization);
    $other = Chamber::factory()->create(['doctor_id' => $doctor->id, 'name' => 'Home Chamber']);

    // Nothing until the organization offers its letterhead.
    $this->actingAs($user)->get('/dashboard/organizations')->assertInertia(fn (Assert $page) => $page->where('memberships.0.letterhead', false));

    $this->actingAs($this->owner)->put('/org/settings/letterhead', ['enabled' => true, 'subtitle' => 'Since 2006', 'show_logo' => true])->assertSessionHasNoErrors();
    $this->actingAs($user)->put("/dashboard/organizations/{$this->organization->id}/letterhead", ['chamber_ids' => [$chamber->id, 999999]])->assertSessionHasNoErrors();

    expect(OrganizationDoctor::query()->sole()->letterhead_chambers)->toBe([$chamber->id]);

    $this->actingAs($user)->get('/dashboard/prescriptions/write')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('chambers', fn ($chambers) => collect($chambers)->firstWhere('id', $chamber->id)['letterhead']['name'] === 'Square Hospital'
            && collect($chambers)->firstWhere('id', $chamber->id)['letterhead']['subtitle'] === 'Since 2006'
            && collect($chambers)->firstWhere('id', $chamber->id)['letterhead']['address'] === 'Panthapath, Dhaka'
            && collect($chambers)->firstWhere('id', $other->id)['letterhead'] === null));

    // A chamber uses one letterhead: picking it for a second organization takes it from the first.
    $second = Organization::factory()->create(['type' => 'clinic', 'settings' => ['letterhead' => ['enabled' => true, 'show_logo' => false]]]);
    OrganizationDoctor::query()->create(['organization_id' => $second->id, 'doctor_id' => $doctor->id, 'status' => MembershipStatus::Active, 'joined_at' => now()]);
    $this->actingAs($user)->put("/dashboard/organizations/{$second->id}/letterhead", ['chamber_ids' => [$chamber->id]]);
    expect(OrganizationDoctor::query()->where('organization_id', $this->organization->id)->value('letterhead_chambers'))->toBeNull();

    // Leaving puts the doctor's own header back.
    $this->actingAs($user)->delete("/dashboard/organizations/{$second->id}");
    $this->actingAs($user)->get('/dashboard/prescriptions/write')->assertInertia(fn (Assert $page) => $page
        ->where('chambers', fn ($chambers) => collect($chambers)->every(fn ($item) => $item['letterhead'] === null)));
});

it('keeps letterheads to organization types that offer them', function (): void {
    $this->organization->update(['type' => 'pharma']);
    $this->actingAs($this->owner)->put('/org/settings/letterhead', ['enabled' => true, 'show_logo' => true])->assertNotFound();
    $this->actingAs($this->owner)->get('/org/settings')->assertInertia(fn (Assert $page) => $page->where('letterhead', null));

    $this->organization->update(['type' => 'hospital']);
    $viewer = User::factory()->role(UserRole::Organization)->create();
    OrganizationMember::query()->create(['organization_id' => $this->organization->id, 'user_id' => $viewer->id, 'role' => OrgRole::Viewer]);
    $this->actingAs($viewer)->put('/org/settings/letterhead', ['enabled' => true, 'show_logo' => true])->assertForbidden();
    $this->actingAs($viewer)->get('/org/reports')->assertOk();
});
