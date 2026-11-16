<?php

declare(strict_types=1);

use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Doctors\Models\Doctor;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->seed(CatalogSeeder::class);
});

function impersonationAdmin(): User
{
    return User::factory()->create(['role' => UserRole::Admin]);
}

function impersonationDoctor(array $state = []): User
{
    $user = User::factory()->create(['role' => UserRole::Doctor, ...$state]);
    Doctor::factory()->create(['user_id' => $user->id]);

    return $user;
}

it('lets an admin view the app as a doctor and come back', function (): void {
    $admin = impersonationAdmin();
    $doctor = impersonationDoctor();

    $this->actingAs($admin)->post("/admin/users/{$doctor->id}/impersonate")->assertRedirect('/dashboard');

    $this->assertAuthenticatedAs($doctor);
    expect(session('impersonator_id'))->toBe($admin->id);

    $this->get('/dashboard/chambers')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('impersonating.name', $doctor->name)
        ->where('impersonating.admin', $admin->name));

    $this->post('/admin/impersonate/stop')->assertRedirect('/admin/users');

    $this->assertAuthenticatedAs($admin);
    expect(session()->has('impersonator_id'))->toBeFalse();
});

it('can view any active account: assistant, patient and another admin', function (): void {
    $admin = impersonationAdmin();

    foreach ([[UserRole::Assistant, '/dashboard'], [UserRole::Patient, '/'], [UserRole::Admin, '/admin']] as [$role, $home]) {
        $target = User::factory()->create(['role' => $role]);

        $this->actingAs($admin)->post("/admin/users/{$target->id}/impersonate")->assertRedirect($home);
        $this->assertAuthenticatedAs($target);

        $this->post('/admin/impersonate/stop')->assertRedirect('/admin/users');
        $this->assertAuthenticatedAs($admin);
    }
});

it('refuses yourself, inactive accounts and nested impersonation', function (): void {
    $admin = impersonationAdmin();
    $doctor = impersonationDoctor();
    $inactive = impersonationDoctor(['is_active' => false]);

    $this->actingAs($admin)->postJson("/admin/users/{$admin->id}/impersonate")->assertStatus(422);
    $this->postJson("/admin/users/{$inactive->id}/impersonate")->assertStatus(422);
    $this->assertAuthenticatedAs($admin);

    $this->post("/admin/users/{$doctor->id}/impersonate")->assertRedirect('/dashboard');
    $other = impersonationDoctor();
    $this->postJson("/admin/users/{$other->id}/impersonate")->assertForbidden();
    $this->assertAuthenticatedAs($doctor);
});

it('keeps everyone else out of impersonation', function (): void {
    $doctor = impersonationDoctor();
    $target = impersonationDoctor();

    $this->post("/admin/users/{$target->id}/impersonate")->assertRedirect();
    $this->assertGuest();

    $this->actingAs($doctor)->postJson("/admin/users/{$target->id}/impersonate")->assertForbidden();
    $this->postJson('/admin/impersonate/stop')->assertForbidden();
    $this->assertAuthenticatedAs($doctor);
});

it('lets an admin open the doctor dashboard even when the doctor has unverified contacts', function (): void {
    $admin = impersonationAdmin();
    $doctor = impersonationDoctor(['email_verified_at' => null, 'phone_verified_at' => null]);

    $this->actingAs($doctor)->get('/dashboard/chambers')->assertRedirect();

    $this->actingAs($admin)->post("/admin/users/{$doctor->id}/impersonate");
    $this->get('/dashboard/chambers')->assertOk();
});

it('signs out completely when the original admin is no longer valid', function (): void {
    $admin = impersonationAdmin();
    $doctor = impersonationDoctor();

    $this->actingAs($admin)->post("/admin/users/{$doctor->id}/impersonate");
    $admin->update(['is_active' => false]);

    $this->postJson('/admin/impersonate/stop')->assertForbidden();
    $this->assertGuest();
});

it('shows the exit banner on public pages only while impersonating', function (): void {
    $admin = impersonationAdmin();
    $patient = User::factory()->create(['role' => UserRole::Patient]);

    $this->actingAs($patient)->get('/')->assertOk()->assertDontSee(route('admin.impersonate.stop'), false);

    $this->actingAs($admin)->post("/admin/users/{$patient->id}/impersonate");

    $this->get('/')->assertOk()->assertSee(route('admin.impersonate.stop'), false);
});
