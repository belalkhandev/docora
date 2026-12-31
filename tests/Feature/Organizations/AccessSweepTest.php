<?php

use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Organizations\Enums\MembershipStatus;
use App\Modules\Organizations\Enums\OrgPermission;
use App\Modules\Organizations\Enums\OrgRole;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationDoctor;
use App\Modules\Organizations\Models\OrganizationInvitation;
use App\Modules\Organizations\Models\OrganizationMember;
use App\Modules\Organizations\Models\OrganizationSubscription;
use App\Modules\Prescriptions\Models\Drug;
use App\Modules\Prescriptions\Models\DrugGeneric;

beforeEach(function (): void {
    $this->seed(CatalogSeeder::class);
    DrugGeneric::query()->insert(['name' => 'Paracetamol', 'classes' => '[]', 'sections' => '[]']);
});

/** One organization with a doctor, an invitation, a plan, a medicine and an owner. */
function sweepOrg(string $name): array
{
    $owner = User::factory()->role(UserRole::Organization)->create();
    $organization = Organization::factory()->withOwner($owner)->create(['name' => $name, 'type' => 'hospital']);
    $doctor = Doctor::factory()->create(['user_id' => User::factory()->create()->id]);
    $plan = OrganizationSubscription::query()->create(['organization_id' => $organization->id, 'feature' => 'prescriptions', 'seats' => 3, 'starts_at' => now(), 'ends_at' => now()->addMonth()]);
    $membership = OrganizationDoctor::query()->create(['organization_id' => $organization->id, 'doctor_id' => $doctor->id, 'status' => MembershipStatus::Active, 'joined_at' => now(), 'subscription_id' => $plan->id]);
    $invitation = OrganizationInvitation::query()->create(['organization_id' => $organization->id, 'phone' => '0171'.fake()->unique()->numerify('#######'), 'token' => hash('sha256', fake()->uuid()), 'expires_at' => now()->addDays(7)]);
    $drug = Drug::query()->create(['brand' => "{$name} Pain", 'generic' => 'Paracetamol', 'form' => 'Tab.', 'strength' => '500 mg', 'classes' => [], 'organization_id' => $organization->id]);
    $member = OrganizationMember::query()->where('organization_id', $organization->id)->sole();

    return compact('owner', 'organization', 'doctor', 'plan', 'membership', 'invitation', 'drug', 'member');
}

it('enforces each staff role on each panel route', function (): void {
    $org = sweepOrg('Alpha');
    $routes = [
        ['get', '/org', null],
        ['get', '/org/doctors', null],
        ['get', '/org/reports', OrgPermission::ReportsView],
        ['post', '/org/doctors/invitations', OrgPermission::DoctorsManage],
        ['post', "/org/doctors/invitations/{$org['invitation']->id}/resend", OrgPermission::DoctorsManage],
        ['delete', "/org/doctors/invitations/{$org['invitation']->id}", OrgPermission::DoctorsManage],
        ['delete', "/org/doctors/{$org['membership']->id}", OrgPermission::DoctorsManage],
        ['patch', "/org/doctors/{$org['membership']->id}/seat", OrgPermission::SeatsManage],
        ['post', '/org/doctors', OrgPermission::DoctorsManage],
        ['get', "/org/doctors/{$org['membership']->id}/chambers", OrgPermission::DoctorsManage],
        ['post', "/org/doctors/{$org['membership']->id}/chambers", OrgPermission::DoctorsManage],
        ['get', '/org/appointments', OrgPermission::AppointmentsView],
        ['post', '/org/appointments', OrgPermission::AppointmentsManage],
        ['get', '/org/appointments/1/edit', OrgPermission::AppointmentsManage],
        ['put', '/org/appointments/1', OrgPermission::AppointmentsManage],
        ['patch', '/org/appointments/1/status', OrgPermission::AppointmentsView],
        ['get', '/org/appointments/queue', OrgPermission::AppointmentsStatus],
        ['post', '/org/appointments/queue/1/next', OrgPermission::AppointmentsStatus],
        ['post', '/org/appointments/queue/screen', OrgPermission::AppointmentsStatus],
        ['get', '/org/bills', OrgPermission::BillsManage],
        ['get', '/org/bills/new', OrgPermission::BillsManage],
        ['post', '/org/bills', OrgPermission::BillsManage],
        ['get', '/org/bills/1', OrgPermission::BillsManage],
        ['get', '/org/bills/1/receipt', OrgPermission::BillsManage],
        ['post', '/org/bills/1/payments', OrgPermission::BillsManage],
        ['post', '/org/bills/1/refunds', OrgPermission::BillsAdjust],
        ['post', '/org/bills/1/discount', OrgPermission::BillsAdjust],
        ['post', '/org/bills/1/cancel', OrgPermission::BillsAdjust],
        ['get', '/org/lab', OrgPermission::LabManage],
        ['patch', '/org/lab/1/status', OrgPermission::LabManage],
        ['post', '/org/lab/1/report', OrgPermission::LabManage],
        ['get', '/org/lab/1/report', OrgPermission::LabManage],
        ['get', '/org/lab/tests', OrgPermission::LabPrices],
        ['get', '/org/lab/tests/names', OrgPermission::LabPrices],
        ['post', '/org/lab/tests', OrgPermission::LabPrices],
        ['put', '/org/lab/tests/1', OrgPermission::LabPrices],
        ['get', '/org/sms', OrgPermission::SmsManage],
        ['get', '/org/sms/logs', OrgPermission::SmsManage],
        ['get', '/org/sms/send', OrgPermission::SmsManage],
        ['post', '/org/sms/send', OrgPermission::SmsManage],
        ['get', '/org/sms/buy', OrgPermission::SmsManage],
        ['post', '/org/sms/buy', OrgPermission::SmsManage],
        ['post', '/org/sms/buy/online', OrgPermission::SmsManage],
        ['get', '/org/sms/settings', OrgPermission::SmsManage],
        ['put', '/org/sms/settings', OrgPermission::SmsManage],
        ['patch', '/org/sms/settings/switches', OrgPermission::SmsManage],
        ['put', '/org/sms/settings/templates/received', OrgPermission::SmsManage],
        ['post', '/org/sms/settings/custom', OrgPermission::SmsManage],
        ['put', '/org/sms/settings/custom/1', OrgPermission::SmsManage],
        ['delete', '/org/sms/settings/custom/1', OrgPermission::SmsManage],
        ['get', '/org/medicines', null],
        ['post', '/org/medicines', OrgPermission::MedicinesManage],
        ['put', "/org/medicines/{$org['drug']->id}", OrgPermission::MedicinesManage],
        ['patch', "/org/medicines/{$org['drug']->id}/active", OrgPermission::MedicinesManage],
        ['post', '/org/medicines/import/preview', OrgPermission::MedicinesManage],
        ['post', '/org/medicines/import', OrgPermission::MedicinesManage],
        ['get', '/org/billing', OrgPermission::BillingManage],
        ['get', '/org/billing/quote', OrgPermission::BillingManage],
        ['post', '/org/billing', OrgPermission::BillingManage],
        ['post', '/org/billing/online', OrgPermission::BillingManage],
        ['get', '/org/page', OrgPermission::PageEdit],
        ['put', '/org/page', OrgPermission::PageEdit],
        ['patch', '/org/page/publish', OrgPermission::PageEdit],
        ['delete', '/org/page/gallery/0', OrgPermission::PageEdit],
        ['get', '/org/staff', OrgPermission::StaffManage],
        ['post', '/org/staff', OrgPermission::StaffManage],
        ['patch', "/org/staff/{$org['member']->id}", OrgPermission::StaffManage],
        ['delete', "/org/staff/{$org['member']->id}", OrgPermission::StaffManage],
        ['get', '/org/settings', OrgPermission::ProfileEdit],
        ['put', '/org/settings', OrgPermission::ProfileEdit],
        ['put', '/org/settings/letterhead', OrgPermission::ProfileEdit],
    ];

    foreach (OrgRole::cases() as $role) {
        $user = User::factory()->role(UserRole::Organization)->create();
        OrganizationMember::query()->create(['organization_id' => $org['organization']->id, 'user_id' => $user->id, 'role' => $role]);

        foreach ($routes as [$method, $uri, $permission]) {
            $status = $this->actingAs($user)->{$method.'Json'}($uri)->getStatusCode();
            $allowed = $permission === null || $role->can($permission);

            expect($status === 403)->toBe(! $allowed, "{$role->value} {$method} {$uri} returned {$status}");
        }
    }
});

it('enforces each staff role on each pathology route, and hides the routes from a hospital', function (): void {
    $org = sweepOrg('Alpha')['organization'];
    $routes = [
        ['get', '/org/bills/patients', OrgPermission::BillsManage],
        ['get', '/org/lab/bills/1', OrgPermission::LabManage],
        ['post', '/org/lab/bills/1/collect', OrgPermission::LabManage],
        ['get', '/org/lab/bills/1/print', OrgPermission::LabManage],
        ['get', '/org/lab/1/results', OrgPermission::LabManage],
        ['put', '/org/lab/1/results', OrgPermission::LabManage],
        ['delete', '/org/lab/1/results', OrgPermission::LabManage],
        ['get', '/org/lab/1/print', OrgPermission::LabManage],
        ['post', '/org/lab/1/results/return', OrgPermission::LabVerify],
        ['post', '/org/lab/1/results/correct', OrgPermission::LabVerify],
        ['get', '/org/lab/setup/tests/new', OrgPermission::LabPrices],
        ['post', '/org/lab/setup/tests', OrgPermission::LabPrices],
        ['get', '/org/lab/setup/tests/1', OrgPermission::LabPrices],
        ['put', '/org/lab/setup/tests/1', OrgPermission::LabPrices],
        ['get', '/org/lab/setup/library', OrgPermission::LabPrices],
        ['post', '/org/lab/setup/library', OrgPermission::LabPrices],
        ['get', '/org/lab/setup/packages', OrgPermission::LabPrices],
        ['post', '/org/lab/setup/packages', OrgPermission::LabPrices],
        ['put', '/org/lab/setup/packages/1', OrgPermission::LabPrices],
        ['get', '/org/lab/setup/accessories', OrgPermission::LabPrices],
        ['post', '/org/lab/setup/accessories', OrgPermission::LabPrices],
        ['put', '/org/lab/setup/accessories/1', OrgPermission::LabPrices],
        ['get', '/org/lab/setup/print', OrgPermission::LabPrices],
        ['put', '/org/lab/setup/print', OrgPermission::LabPrices],
        ['post', '/org/lab/setup/signatories', OrgPermission::LabPrices],
        ['post', '/org/lab/setup/signatories/1', OrgPermission::LabPrices],
    ];
    $staff = collect(OrgRole::cases())->mapWithKeys(function (OrgRole $role) use ($org): array {
        $user = User::factory()->role(UserRole::Organization)->create();
        OrganizationMember::query()->create(['organization_id' => $org->id, 'user_id' => $user->id, 'role' => $role]);

        return [$role->value => $user];
    });

    foreach ($routes as [$method, $uri, $permission]) {
        $status = $this->actingAs($staff[OrgRole::Owner->value])->{$method.'Json'}($uri)->getStatusCode();
        expect($status)->toBe(404, "hospital {$method} {$uri} returned {$status}");
    }

    $org->update(['type' => 'diagnostic']);

    foreach (OrgRole::cases() as $role) {
        foreach ($routes as [$method, $uri, $permission]) {
            $status = $this->actingAs($staff[$role->value]->fresh())->{$method.'Json'}($uri)->getStatusCode();
            expect($status === 403)->toBe(! $role->can($permission), "{$role->value} {$method} {$uri} returned {$status}");
        }
    }
});

it('keeps one organization out of another organization\'s records', function (): void {
    $a = sweepOrg('Alpha');
    $b = sweepOrg('Beta');
    $this->actingAs($a['owner']);

    $this->deleteJson("/org/doctors/{$b['membership']->id}")->assertNotFound();
    $this->getJson("/org/doctors/{$b['membership']->id}/chambers")->assertNotFound();
    $this->patchJson("/org/doctors/{$b['membership']->id}/seat", ['subscription_id' => null])->assertNotFound();
    $this->patchJson("/org/doctors/{$a['membership']->id}/seat", ['subscription_id' => $b['plan']->id])->assertNotFound();
    $this->postJson("/org/doctors/invitations/{$b['invitation']->id}/resend")->assertNotFound();
    $this->deleteJson("/org/doctors/invitations/{$b['invitation']->id}")->assertNotFound();
    $this->patchJson("/org/staff/{$b['member']->id}", ['role' => 'viewer'])->assertNotFound();
    $this->deleteJson("/org/staff/{$b['member']->id}")->assertNotFound();
    $this->putJson("/org/medicines/{$b['drug']->id}", ['brand' => 'Hijack', 'generic' => 'Paracetamol', 'form' => 'Tab.'])->assertNotFound();
    $this->patchJson("/org/medicines/{$b['drug']->id}/active", ['active' => false])->assertNotFound();
    $this->getJson("/org/billing/quote?kind=extend&subscription_id={$b['plan']->id}&months=1")->assertUnprocessable();
    $this->postJson('/org/billing', ['kind' => 'extend', 'subscription_id' => $b['plan']->id, 'months' => 1, 'method' => 'bkash', 'transaction_ref' => 'TRX12345'])->assertUnprocessable();
    $this->postJson('/org/switch', ['organization_id' => $b['organization']->id])->assertForbidden();

    // Global and doctor-owned drugs are not the organization's either.
    $global = Drug::query()->create(['brand' => 'Napa', 'generic' => 'Paracetamol', 'form' => 'Tab.', 'strength' => '500 mg', 'classes' => []]);
    $this->patchJson("/org/medicines/{$global->id}/active", ['active' => false])->assertNotFound();

    $this->getJson('/org/billing')->assertOk();
    $this->get('/org/billing')->assertInertia(fn ($page) => $page->has('subscriptions', 1)->where('subscriptions.0.id', $a['plan']->id));
    $this->get('/org/doctors')->assertInertia(fn ($page) => $page->has('doctors', 1)->where('doctors.0.doctor_id', $a['doctor']->id));

    expect($b['membership']->fresh()->status)->toBe(MembershipStatus::Active)
        ->and($b['membership']->fresh()->subscription_id)->toBe($b['plan']->id)
        ->and($b['invitation']->fresh()->status->value)->toBe('pending')
        ->and($b['member']->fresh()->role)->toBe(OrgRole::Owner)
        ->and($b['drug']->fresh()->brand)->toBe('Beta Pain')
        ->and($b['drug']->fresh()->is_active)->toBeTrue()
        ->and($global->fresh()->is_active)->toBeTrue();
});

it('keeps doctors to their own memberships and organizations out of the admin and doctor areas', function (): void {
    $a = sweepOrg('Alpha');
    $b = sweepOrg('Beta');

    // A doctor cannot change a membership that is not theirs.
    $this->actingAs($a['doctor']->user)->putJson("/dashboard/organizations/{$b['organization']->id}", ['show_on_org_page' => false, 'catalog_enabled' => false])->assertNotFound();
    $this->actingAs($a['doctor']->user)->putJson("/dashboard/organizations/{$b['organization']->id}/letterhead", ['chamber_ids' => []])->assertNotFound();
    $this->actingAs($a['doctor']->user)->deleteJson("/dashboard/organizations/{$b['organization']->id}")->assertNotFound();
    $this->actingAs($a['doctor']->user)->postJson("/dashboard/organizations/invitations/{$b['invitation']->id}/accept", ['show_on_org_page' => true, 'catalog_enabled' => true, 'consent' => true])->assertUnprocessable();

    foreach (['/admin/organizations', '/admin/org-invoices', '/admin/org-pricing', '/dashboard/organizations', '/dashboard'] as $uri) {
        $status = $this->actingAs($a['owner'])->get($uri)->getStatusCode();
        expect(in_array($status, [302, 403], true))->toBeTrue("organization owner reached {$uri} ({$status})");
    }

    expect($b['membership']->fresh()->catalog_enabled)->toBeTrue()->and($b['membership']->fresh()->status)->toBe(MembershipStatus::Active);
});
