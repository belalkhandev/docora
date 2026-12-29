<?php

use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Organizations\Enums\InvitationStatus;
use App\Modules\Organizations\Enums\MembershipStatus;
use App\Modules\Organizations\Enums\OrgRole;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationDoctor;
use App\Modules\Organizations\Models\OrganizationInvitation;
use App\Modules\Organizations\Models\OrganizationMember;
use App\Modules\Organizations\Services\OrganizationDirectory;
use App\Modules\Sms\Models\SmsLog;
use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->seed(CatalogSeeder::class);
    $this->owner = User::factory()->role(UserRole::Organization)->create();
    $this->organization = Organization::factory()->withOwner($this->owner)->create(['name' => 'Square Hospital']);
});

function orgDoctor(string $phone = '01711222333', string $bmdc = 'A-55555'): array
{
    $user = User::factory()->create(['phone' => $phone]);
    $doctor = Doctor::factory()->create(['user_id' => $user->id, 'phone' => $phone, 'registration_number' => $bmdc]);

    return [$user, $doctor];
}

function orgStaff(Organization $organization, OrgRole $role): User
{
    $user = User::factory()->role(UserRole::Organization)->create();
    OrganizationMember::query()->create(['organization_id' => $organization->id, 'user_id' => $user->id, 'role' => $role]);

    return $user;
}

/** The token is only ever in the SMS; pull it from the link. */
function inviteToken(): string
{
    $body = SmsLog::query()->latest('id')->value('body');
    preg_match('#/join/org/([A-Za-z0-9]{40})#', (string) $body, $match);

    return $match[1];
}

it('runs invite, accept and active on both sides', function (): void {
    [$user, $doctor] = orgDoctor();

    $this->actingAs($this->owner)->post('/org/doctors/invitations', ['by' => 'phone', 'value' => '+8801711222333'])->assertRedirect()->assertSessionHasNoErrors();

    $invitation = OrganizationInvitation::query()->sole();
    expect($invitation->doctor_id)->toBe($doctor->id)
        ->and($invitation->phone)->toBe('01711222333')
        ->and($invitation->token)->toHaveLength(64)
        ->and(SmsLog::query()->where('recipient', '01711222333')->value('body'))->toContain('Square Hospital invited you');

    $this->actingAs($user)->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('panel.orgInvites', 1));
    $this->actingAs($user)->get('/dashboard/organizations')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Dashboard/Organizations/Index')
        ->has('invitations', 1)
        ->where('invitations.0.organization', 'Square Hospital')
        ->has('consent'));

    $this->actingAs($user)->post("/dashboard/organizations/invitations/{$invitation->id}/accept", ['show_on_org_page' => false, 'catalog_enabled' => true])
        ->assertSessionHasErrors('consent');

    $this->actingAs($user)->post("/dashboard/organizations/invitations/{$invitation->id}/accept", ['show_on_org_page' => false, 'catalog_enabled' => true, 'consent' => true])
        ->assertRedirect()->assertSessionHasNoErrors();

    $membership = OrganizationDoctor::query()->sole();
    expect($membership->status)->toBe(MembershipStatus::Active)
        ->and($membership->show_on_org_page)->toBeFalse()
        ->and($membership->consent_version)->toBe(config('b2b.consent_version'))
        ->and($invitation->fresh()->status)->toBe(InvitationStatus::Accepted)
        ->and(app(OrganizationDirectory::class)->activeOrgIdsFor($doctor->id))->toBe([$this->organization->id]);

    $this->actingAs($this->owner)->get('/org/doctors')->assertInertia(fn (Assert $page) => $page
        ->has('doctors', 1)
        ->where('doctors.0.doctor_id', $doctor->id)
        ->has('invitations', 0));

    $this->actingAs($user)->get('/dashboard/organizations')->assertInertia(fn (Assert $page) => $page->has('invitations', 0)->has('memberships', 1));
});

it('invites by BMDC number and refuses unknown numbers', function (): void {
    [, $doctor] = orgDoctor(bmdc: 'A-12345');

    $this->actingAs($this->owner)->post('/org/doctors/invitations', ['by' => 'bmdc', 'value' => 'A-99999'])->assertSessionHasErrors('value');
    $noPhone = Doctor::factory()->create(['user_id' => User::factory()->create(['phone' => null])->id, 'phone' => '123', 'registration_number' => 'A-00001']);
    $this->actingAs($this->owner)->post('/org/doctors/invitations', ['by' => 'bmdc', 'value' => 'A-00001'])
        ->assertSessionHasErrors(['value' => __('organizations::messages.doctor_no_phone')]);
    $this->actingAs($this->owner)->post('/org/doctors/invitations', ['by' => 'bmdc', 'value' => 'A-12345'])->assertSessionHasNoErrors();

    expect(OrganizationInvitation::query()->sole()->doctor_id)->toBe($doctor->id);

    $this->actingAs($this->owner)->post('/org/doctors/invitations', ['by' => 'phone', 'value' => $doctor->phone])->assertSessionHasErrors('value');
});

it('links an invitation to an unregistered phone after signup', function (): void {
    $this->actingAs($this->owner)->post('/org/doctors/invitations', ['by' => 'phone', 'value' => '01999000111'])->assertSessionHasNoErrors();
    expect(SmsLog::query()->latest('id')->value('body'))->toContain('Create your free doctor account');

    [$user] = orgDoctor('01999000111');

    $this->actingAs($user)->get('/dashboard/organizations')->assertInertia(fn (Assert $page) => $page->has('invitations', 1));
});

it('links an invitation through the SMS link when the doctor signed up with another phone', function (): void {
    $this->actingAs($this->owner)->post('/org/doctors/invitations', ['by' => 'phone', 'value' => '01999000111'])->assertSessionHasNoErrors();
    $token = inviteToken();
    auth()->logout();

    $this->get("/join/org/{$token}")->assertRedirect();

    [$user, $doctor] = orgDoctor('01888000222');

    $this->actingAs($user)->get('/dashboard/organizations')->assertInertia(fn (Assert $page) => $page->has('invitations', 1));
    expect(OrganizationInvitation::query()->sole()->doctor_id)->toBe($doctor->id);

    // A token already claimed by one doctor cannot be taken by another.
    [$other] = orgDoctor('01777000333', 'A-77777');
    $this->actingAs($other)->withSession(['org.invite_token' => $token])->get('/dashboard/organizations')->assertInertia(fn (Assert $page) => $page->has('invitations', 0));
});

it('ends membership at once on leave and on remove', function (): void {
    [$user, $doctor] = orgDoctor();
    $membership = OrganizationDoctor::query()->create(['organization_id' => $this->organization->id, 'doctor_id' => $doctor->id, 'status' => MembershipStatus::Active, 'joined_at' => now()]);
    expect(app(OrganizationDirectory::class)->activeOrgIdsFor($doctor->id))->toBe([$this->organization->id]);

    $this->actingAs($user)->delete("/dashboard/organizations/{$this->organization->id}")->assertRedirect();
    expect($membership->fresh()->status)->toBe(MembershipStatus::Left)
        ->and($membership->fresh()->ended_at)->not->toBeNull()
        ->and(app(OrganizationDirectory::class)->activeOrgIdsFor($doctor->id))->toBe([]);

    $membership->refresh()->update(['status' => MembershipStatus::Active, 'ended_at' => null]);
    app(OrganizationDirectory::class)->forget($doctor->id);

    $this->actingAs($this->owner)->delete("/org/doctors/{$membership->id}")->assertRedirect();
    expect($membership->fresh()->status)->toBe(MembershipStatus::Removed)
        ->and(app(OrganizationDirectory::class)->activeOrgIdsFor($doctor->id))->toBe([]);

    // Another organization cannot remove this membership.
    $membership->refresh()->update(['status' => MembershipStatus::Active]);
    $stranger = User::factory()->role(UserRole::Organization)->create();
    Organization::factory()->withOwner($stranger)->create();
    $this->actingAs($stranger)->delete("/org/doctors/{$membership->id}")->assertNotFound();
});

it('lets the doctor decline, and the org resend and cancel', function (): void {
    [$user] = orgDoctor();
    $this->actingAs($this->owner)->post('/org/doctors/invitations', ['by' => 'phone', 'value' => '01711222333']);
    $invitation = OrganizationInvitation::query()->sole();

    $this->actingAs($this->owner)->post("/org/doctors/invitations/{$invitation->id}/resend")->assertSessionHasNoErrors();
    expect(SmsLog::query()->count())->toBe(2);

    $this->actingAs($user)->post("/dashboard/organizations/invitations/{$invitation->id}/decline")->assertRedirect();
    expect($invitation->fresh()->status)->toBe(InvitationStatus::Declined);

    $this->actingAs($this->owner)->post('/org/doctors/invitations', ['by' => 'phone', 'value' => '01711222333'])->assertSessionHasNoErrors();
    $second = OrganizationInvitation::query()->latest('id')->first();
    $this->actingAs($this->owner)->delete("/org/doctors/invitations/{$second->id}")->assertRedirect();
    expect($second->fresh()->status)->toBe(InvitationStatus::Cancelled);

    $this->actingAs($user)->post("/dashboard/organizations/invitations/{$second->id}/accept", ['show_on_org_page' => true, 'catalog_enabled' => true, 'consent' => true])
        ->assertSessionHasErrors('invitation');
    expect(OrganizationDoctor::query()->count())->toBe(0);
});

it('does not let pending organizations invite, and caps invites per day', function (): void {
    $this->organization->update(['status' => 'pending']);
    $this->actingAs($this->owner)->post('/org/doctors/invitations', ['by' => 'phone', 'value' => '01711222333'])->assertSessionHasErrors('value');

    $this->organization->update(['status' => 'active']);
    config(['b2b.invites_per_day' => 1]);
    $this->actingAs($this->owner)->post('/org/doctors/invitations', ['by' => 'phone', 'value' => '01711222333'])->assertSessionHasNoErrors();
    $this->actingAs($this->owner)->post('/org/doctors/invitations', ['by' => 'phone', 'value' => '01711222444'])->assertSessionHasErrors('value');
});

it('hides expired invitations from the doctor', function (): void {
    [$user] = orgDoctor();
    $this->actingAs($this->owner)->post('/org/doctors/invitations', ['by' => 'phone', 'value' => '01711222333']);
    OrganizationInvitation::query()->update(['expires_at' => now()->subMinute()]);

    $this->actingAs($user)->get('/dashboard/organizations')->assertInertia(fn (Assert $page) => $page->has('invitations', 0));
});

it('enforces staff roles on every org route', function (): void {
    $routes = [
        ['post', '/org/doctors/invitations', 'doctors.manage'],
        ['delete', '/org/doctors/1', 'doctors.manage'],
        ['get', '/org/staff', 'staff.manage'],
        ['post', '/org/staff', 'staff.manage'],
        ['patch', '/org/staff/1', 'staff.manage'],
        ['delete', '/org/staff/1', 'staff.manage'],
        ['get', '/org/settings', 'profile.edit'],
        ['put', '/org/settings', 'profile.edit'],
    ];

    foreach ([OrgRole::Catalog, OrgRole::Viewer] as $role) {
        $user = orgStaff($this->organization, $role);

        foreach ($routes as [$method, $uri]) {
            $this->actingAs($user)->{$method}($uri)->assertForbidden();
        }

        $this->actingAs($user)->get('/org')->assertOk();
        $this->actingAs($user)->get('/org/doctors')->assertOk()->assertInertia(fn (Assert $page) => $page->where('canManage', false));
    }

    $manager = orgStaff($this->organization, OrgRole::Manager);
    $this->actingAs($manager)->get('/org/staff')->assertForbidden();
    $this->actingAs($manager)->get('/org/settings')->assertForbidden();
    $this->actingAs($manager)->get('/org/doctors')->assertInertia(fn (Assert $page) => $page->where('canManage', true));

    // Doctors and other roles never reach the doctor-side routes of another kind, and vice versa.
    [$doctorUser] = orgDoctor();
    $this->actingAs($doctorUser)->get('/org/doctors')->assertForbidden();
    $this->actingAs($this->owner)->get('/dashboard/organizations')->assertForbidden();
});

it('manages staff with owner protections', function (): void {
    $admin = orgStaff($this->organization, OrgRole::Admin);

    $this->actingAs($admin)->post('/org/staff', ['name' => 'Karim', 'email' => 'karim@square.test', 'phone' => '01600000001', 'role' => 'owner'])->assertSessionHasErrors('role');
    $this->actingAs($admin)->post('/org/staff', ['name' => 'Karim', 'email' => 'karim@square.test', 'phone' => '01600000001', 'role' => 'catalog'])->assertSessionHasNoErrors();

    $karim = User::query()->where('email', 'karim@square.test')->sole();
    expect($karim->role)->toBe(UserRole::Organization)
        ->and(SmsLog::query()->where('recipient', '01600000001')->exists())->toBeTrue();

    $member = OrganizationMember::query()->where('user_id', $karim->id)->sole();
    $this->actingAs($admin)->patch("/org/staff/{$member->id}", ['role' => 'manager'])->assertSessionHasNoErrors();
    expect($member->fresh()->role)->toBe(OrgRole::Manager);

    $ownerMember = OrganizationMember::query()->where('user_id', $this->owner->id)->sole();
    $this->actingAs($admin)->delete("/org/staff/{$ownerMember->id}")->assertSessionHasErrors('role');
    $this->actingAs($this->owner)->patch("/org/staff/{$ownerMember->id}", ['role' => 'admin'])->assertSessionHasErrors('role');

    // A doctor's login cannot be added as staff.
    [$doctorUser] = orgDoctor();
    $this->actingAs($admin)->post('/org/staff', ['name' => 'Dr', 'email' => $doctorUser->email, 'phone' => '01600000002', 'role' => 'viewer'])->assertSessionHasErrors('email');

    $this->actingAs($admin)->delete("/org/staff/{$member->id}")->assertRedirect();
    expect(OrganizationMember::query()->whereKey($member->id)->exists())->toBeFalse();
});

it('saves settings and switches between organizations', function (): void {
    $this->actingAs($this->owner)->put('/org/settings', ['name' => 'Square Hospitals Ltd', 'phone' => '029999999', 'address' => 'Panthapath'])->assertSessionHasNoErrors();
    expect($this->organization->fresh()->name)->toBe('Square Hospitals Ltd');

    $second = Organization::factory()->create(['name' => 'Square Diagnostics']);
    OrganizationMember::query()->create(['organization_id' => $second->id, 'user_id' => $this->owner->id, 'role' => OrgRole::Viewer]);

    $this->actingAs($this->owner)->get('/org')->assertInertia(fn (Assert $page) => $page->has('panel.organizations', 2)->where('organization.name', 'Square Hospitals Ltd'));
    $this->actingAs($this->owner)->post('/org/switch', ['organization_id' => $second->id])->assertRedirect(route('org.index'));
    $this->actingAs($this->owner)->get('/org')->assertInertia(fn (Assert $page) => $page->where('organization.name', 'Square Diagnostics')->where('role', 'viewer'));

    $other = Organization::factory()->create();
    $this->actingAs($this->owner)->post('/org/switch', ['organization_id' => $other->id])->assertForbidden();
});

it('takes public applications as pending organizations', function (): void {
    $this->withUnencryptedCookie('locale', 'en')->get('/register/organization')->assertOk()->assertSee('Create your organization account')->assertSee('Trade licence no.');
    $this->withUnencryptedCookie('locale', 'bn')->get('/register/organization')->assertOk()->assertSee('আপনার প্রতিষ্ঠানের অ্যাকাউন্ট তৈরি করুন')->assertSee('ট্রেড লাইসেন্স নম্বর');

    $this->post('/register/organization', [
        'type' => 'diagnostic',
        'name' => 'Popular Diagnostics',
        'phone' => '01700000000',
        'address' => 'Dhanmondi',
        'trade_license_no' => 'TL-1',
        'owner_name' => 'Nadia',
        'owner_email' => 'nadia@popular.test',
        'owner_phone' => '01700000009',
        'password' => 'secret-pass',
        'password_confirmation' => 'secret-pass',
    ])->assertRedirect();

    $organization = Organization::query()->where('name', 'Popular Diagnostics')->sole();
    expect($organization->status->value)->toBe('pending')
        ->and($organization->owner()?->email)->toBe('nadia@popular.test');
    $this->assertAuthenticatedAs($organization->owner());

    auth()->logout();
    $apply = fn (string $type, array $more = []) => $this->post('/register/organization', ['type' => $type, ...$more, 'name' => 'X', 'phone' => '1', 'address' => 'a', 'trade_license_no' => 't', 'owner_name' => 'n', 'owner_email' => 'n@x.test', 'owner_phone' => '01700000010', 'password' => 'secret-pass', 'password_confirmation' => 'secret-pass']);

    $apply('pharma')->assertSessionHasErrors('dgda_license_no');
    $apply('pharmacy')->assertSessionHasErrors('dgda_license_no');
    $apply('pharmacy', ['dgda_license_no' => 'DL-7'])->assertSessionHasNoErrors();
    expect(Organization::query()->where('type', 'pharmacy')->sole()->dgda_license_no)->toBe('DL-7');
});

it('opens the application form on the organization type picked on the page for organizations', function (): void {
    $selected = function (string $url): ?string {
        $html = $this->withUnencryptedCookie('locale', 'en')->get($url)->assertOk()->getContent();

        return preg_match('~<option value="(\w+)"\s+selected~', $html, $match) ? $match[1] : null;
    };

    expect($selected('/register/organization'))->toBe('hospital')
        ->and($selected('/register/organization?type=clinic'))->toBe('clinic')
        ->and($selected('/register/organization?type=pharma'))->toBe('pharma')
        ->and($selected('/register/organization?type=bogus'))->toBe('hospital');
});

it('drops a suspended organization from the directory', function (): void {
    [, $doctor] = orgDoctor();
    OrganizationDoctor::query()->create(['organization_id' => $this->organization->id, 'doctor_id' => $doctor->id, 'status' => MembershipStatus::Active, 'joined_at' => now()]);
    expect(app(OrganizationDirectory::class)->activeOrgIdsFor($doctor->id))->toBe([$this->organization->id]);

    $admin = User::factory()->role(UserRole::Admin)->create();
    $this->actingAs($admin)->patch("/admin/organizations/{$this->organization->id}/status", ['status' => 'suspended']);

    expect(Cache::has("b2b.doctor.{$doctor->id}.orgs"))->toBeFalse()
        ->and(app(OrganizationDirectory::class)->activeOrgIdsFor($doctor->id))->toBe([]);
});
