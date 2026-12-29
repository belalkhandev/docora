<?php

use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Auth\Services\ImpersonationService;
use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    $this->withUnencryptedCookie('locale', 'en');
    $this->admin = User::factory()->role(UserRole::Admin)->create(['email' => 'admin@docora.test']);
});

it('has its own login page that shows no other login', function (): void {
    $this->get('/admin/login')->assertOk()
        ->assertSee('Admin login</h1>', false)
        ->assertSee('noindex, nofollow', false)
        ->assertDontSee(route('login'))
        ->assertDontSee(route('locale.switch', 'bn'))
        ->assertDontSee('Join as Doctor');
});

it('logs an admin in and opens the admin page they asked for', function (): void {
    $this->get('/admin/doctors')->assertRedirect(route('admin.login'));

    $this->post('/admin/login', ['email' => 'admin@docora.test', 'password' => 'password'])->assertRedirect('/admin/doctors');
    $this->assertAuthenticatedAs($this->admin);
    $this->get('/admin/login')->assertRedirect('/admin');
});

it('never sends an admin to a page of somebody else after the login', function (): void {
    $this->get('/dashboard')->assertRedirect(route('login'));

    $this->postJson('/admin/login', ['email' => 'admin@docora.test', 'password' => 'password'])
        ->assertOk()->assertJsonPath('data.redirect', '/admin');
});

it('refuses everybody but an active admin with the same answer', function (UserRole $role, bool $active, string $password): void {
    User::factory()->role($role)->create(['email' => 'who@docora.test', 'is_active' => $active]);

    $this->postJson('/admin/login', ['email' => 'who@docora.test', 'password' => $password])
        ->assertJsonValidationErrors(['email' => __('auth.failed')]);
    $this->assertGuest();
})->with([
    'doctor' => [UserRole::Doctor, true, 'password'],
    'assistant' => [UserRole::Assistant, true, 'password'],
    'organization' => [UserRole::Organization, true, 'password'],
    'switched off admin' => [UserRole::Admin, false, 'password'],
    'admin with a wrong password' => [UserRole::Admin, true, 'wrong-password'],
]);

it('does not let an admin in through the login of the others', function (string $path): void {
    $this->postJson($path, ['email' => 'admin@docora.test', 'password' => 'password'])
        ->assertJsonValidationErrors(['email' => __('auth.failed')]);
    $this->assertGuest();
})->with(['/login', '/api/v1/auth/login']);

it('allows five tries a minute', function (): void {
    foreach (range(1, 5) as $try) {
        $this->postJson('/admin/login', ['email' => 'admin@docora.test', 'password' => 'wrong-password'])->assertUnprocessable();
    }

    $this->postJson('/admin/login', ['email' => 'admin@docora.test', 'password' => 'password'])->assertTooManyRequests();
});

it('opens the right login page when a login ended inside a panel', function (string $path, string $login): void {
    $this->get($path, ['X-Inertia' => 'true', 'X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'text/html, application/xhtml+xml'])
        ->assertStatus(409)->assertHeader('X-Inertia-Location', url($login));
})->with([['/admin/doctors', '/admin/login'], ['/dashboard', '/login'], ['/org', '/login']]);

it('keeps an admin logged in until 24 hours pass without activity', function (): void {
    $this->actingAs($this->admin)->get('/admin/ai')->assertOk();

    foreach ([1, 2] as $day) {
        $this->travel(23)->hours();
        $this->get('/admin/ai')->assertOk();
    }

    $this->travel(25)->hours();
    $this->get('/admin/ai')->assertRedirect(route('admin.login'));
    $this->assertGuest();
});

it('ends the login of an admin who left while viewing as a doctor', function (): void {
    $doctor = User::factory()->create();
    $this->actingAs($doctor)->withSession([ImpersonationService::SESSION_KEY => $this->admin->id])->get('/')->assertOk();

    $this->travel(25)->hours();
    $this->post('/admin/impersonate/stop')->assertRedirect();
    $this->assertGuest();
});

it('leaves a doctor logged in after days without activity', function (): void {
    $doctor = User::factory()->create();
    $this->actingAs($doctor)->get('/')->assertOk();

    $this->travel(6)->days();
    $this->get('/')->assertOk();
    $this->assertAuthenticatedAs($doctor);
});

it('ends every login of an account that an admin switches off', function (): void {
    $doctor = User::factory()->create();
    $doctor->createToken('phone');
    DB::table('sessions')->insert(array_map(fn (User $user): array => ['id' => 'session-'.$user->id, 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()], [$doctor, $this->admin]));
    config(['session.driver' => 'database']);

    $this->actingAs($this->admin)->patch("/admin/users/{$doctor->id}", ['active' => 0])->assertRedirect();

    expect(DB::table('sessions')->where('user_id', $doctor->id)->exists())->toBeFalse()
        ->and(DB::table('sessions')->where('id', 'session-'.$this->admin->id)->exists())->toBeTrue()
        ->and($doctor->tokens()->exists())->toBeFalse();
});
