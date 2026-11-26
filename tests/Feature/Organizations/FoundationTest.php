<?php

declare(strict_types=1);

use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Organizations\Enums\OrganizationStatus;
use App\Modules\Organizations\Enums\OrganizationType;
use App\Modules\Organizations\Enums\OrgCapability;
use App\Modules\Organizations\Enums\OrgPermission;
use App\Modules\Organizations\Enums\OrgRole;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationActivity;
use App\Modules\Sms\Models\SmsLog;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    config(['b2b.enabled' => true]);
    $this->admin = User::factory()->role(UserRole::Admin)->create();
});

function orgPayload(array $overrides = []): array
{
    return [
        'type' => 'hospital',
        'name' => 'Square Hospital',
        'phone' => '01711000000',
        'owner_name' => 'Rahim Uddin',
        'owner_email' => 'owner@square.test',
        'owner_phone' => '01811000000',
        'verified' => true,
        ...$overrides,
    ];
}

it('hides every b2b route while the flag is off', function (): void {
    config(['b2b.enabled' => false]);
    $owner = User::factory()->role(UserRole::Organization)->create();
    Organization::factory()->withOwner($owner)->create();

    $this->actingAs($owner)->get('/org')->assertNotFound();
    $this->actingAs($this->admin)->get('/admin/organizations')->assertNotFound();
    $this->actingAs($this->admin)->post('/admin/organizations', orgPayload())->assertNotFound();
    $this->actingAs($this->admin)->get('/admin')->assertInertia(fn (Assert $page) => $page->where('panel.b2b', false));
});

it('lets an admin create an organization whose owner can log in to the panel', function (): void {
    $this->actingAs($this->admin)->post('/admin/organizations', orgPayload())->assertRedirect(route('admin.organizations.index'));

    $organization = Organization::query()->sole();
    $owner = User::query()->where('email', 'owner@square.test')->sole();

    expect($organization->status)->toBe(OrganizationStatus::Active)
        ->and($organization->verified_at)->not->toBeNull()
        ->and($organization->slug)->toBe('square-hospital')
        ->and($owner->role)->toBe(UserRole::Organization)
        ->and($organization->owner()?->is($owner))->toBeTrue()
        ->and(SmsLog::query()->where('recipient', 'like', '%1811000000')->exists())->toBeTrue()
        ->and(OrganizationActivity::query()->where('action', 'organization.created')->where('user_id', $this->admin->id)->exists())->toBeTrue();

    $this->actingAs($owner)->get('/org')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Org/Overview')
        ->where('organization.name', 'Square Hospital')
        ->where('role', 'owner')
        ->where('panel.kind', 'organization')
        ->where('panel.organization.permissions', array_map(fn (OrgPermission $p): string => $p->value, OrgPermission::cases())));
});

it('creates a pending organization when documents are not yet checked', function (): void {
    $this->actingAs($this->admin)->post('/admin/organizations', orgPayload(['verified' => false]))->assertRedirect();

    $organization = Organization::query()->sole();
    expect($organization->status)->toBe(OrganizationStatus::Pending)->and($organization->verified_at)->toBeNull();

    $this->actingAs($organization->owner())->get('/org')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('organization.status', 'pending'));
});

it('validates the organization form', function (): void {
    User::factory()->create(['email' => 'owner@square.test']);

    $this->actingAs($this->admin)->post('/admin/organizations', orgPayload(['type' => 'bank', 'name' => '']))
        ->assertSessionHasErrors(['type', 'name', 'owner_email']);

    expect(Organization::query()->count())->toBe(0);
});

it('keeps the org panel to members of an organization', function (): void {
    $this->get('/org')->assertRedirect(route('login'));

    foreach ([UserRole::Doctor, UserRole::Assistant, UserRole::Patient, UserRole::Admin] as $role) {
        $this->actingAs(User::factory()->role($role)->create())->get('/org')->assertForbidden();
    }

    $this->actingAs(User::factory()->role(UserRole::Organization)->create())->get('/org')->assertForbidden();
});

it('approves, suspends and reactivates an organization', function (): void {
    $owner = User::factory()->role(UserRole::Organization)->create();
    $organization = Organization::factory()->pending()->withOwner($owner)->create();

    $this->actingAs($this->admin)->patch("/admin/organizations/{$organization->id}/status", ['status' => 'active'])->assertRedirect();
    expect($organization->refresh()->status)->toBe(OrganizationStatus::Active)->and($organization->verified_at)->not->toBeNull();

    $this->actingAs($this->admin)->patch("/admin/organizations/{$organization->id}/status", ['status' => 'suspended'])->assertRedirect();
    expect($organization->refresh()->status)->toBe(OrganizationStatus::Suspended);
    $this->actingAs($owner)->get('/org')->assertForbidden();

    $this->actingAs($this->admin)->patch("/admin/organizations/{$organization->id}/status", ['status' => 'active']);
    $this->actingAs($owner)->get('/org')->assertOk();

    expect(OrganizationActivity::query()->where('organization_id', $organization->id)->where('action', 'organization.status')->count())->toBe(3);

    $this->actingAs($this->admin)->patch("/admin/organizations/{$organization->id}/status", ['status' => 'closed'])->assertSessionHasErrors('status');
});

it('lists and filters organizations for admins only', function (): void {
    Organization::factory()->type(OrganizationType::Pharma)->withOwner()->create(['name' => 'Beximco Pharma']);
    Organization::factory()->pending()->withOwner()->create(['name' => 'City Clinic']);

    $this->actingAs(User::factory()->role(UserRole::Doctor)->create())->get('/admin/organizations')->assertForbidden();

    $this->actingAs($this->admin)->get('/admin/organizations?status=pending')->assertInertia(fn (Assert $page) => $page
        ->component('Admin/Organizations/Index')
        ->has('organizations.data', 1)
        ->where('organizations.data.0.name', 'City Clinic')
        ->has('organizations.data.0.owner.id'));

    $this->actingAs($this->admin)->get('/admin/organizations?type=pharma')->assertInertia(fn (Assert $page) => $page->has('organizations.data', 1));
    $this->actingAs($this->admin)->get('/admin/organizations/new')->assertInertia(fn (Assert $page) => $page->component('Admin/Organizations/Form')->has('types', 5));
    $this->actingAs($this->admin)->get('/admin')->assertInertia(fn (Assert $page) => $page->where('panel.b2b', true));
});

it('maps staff roles to permissions and types to capabilities', function (): void {
    expect(OrgRole::Owner->can(OrgPermission::BillingManage))->toBeTrue()
        ->and(OrgRole::Manager->can(OrgPermission::DoctorsManage))->toBeTrue()
        ->and(OrgRole::Manager->can(OrgPermission::BillingManage))->toBeFalse()
        ->and(OrgRole::Catalog->can(OrgPermission::MedicinesManage))->toBeTrue()
        ->and(OrgRole::Catalog->can(OrgPermission::DoctorsManage))->toBeFalse()
        ->and(OrgRole::Viewer->permissions())->toBe([OrgPermission::ReportsView])
        ->and(OrganizationType::Pharma->can(OrgCapability::Medicines))->toBeTrue()
        ->and(OrganizationType::Pharma->can(OrgCapability::Letterhead))->toBeFalse()
        ->and(OrganizationType::Diagnostic->can(OrgCapability::Medicines))->toBeFalse()
        ->and(OrganizationType::Diagnostic->can(OrgCapability::Investigations))->toBeTrue()
        ->and(UserRole::Organization->homePath())->toBe('/org');
});
