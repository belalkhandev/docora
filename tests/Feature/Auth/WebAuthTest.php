<?php

declare(strict_types=1);

use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Doctors\Models\Doctor;

it('shows noindex login and register pages in both locales', function (): void {
    $this->get('/login')->assertOk()->assertSee('lang="bn"', false);
    $this->withUnencryptedCookie('locale', 'en')->get('/login')->assertOk()->assertSee('noindex, nofollow', false)->assertSee('Welcome back, doctor');
    $this->withUnencryptedCookie('locale', 'en')->get('/register')->assertOk()->assertSee('BMDC registration no.');
});

it('logs a doctor in and sends them to the dashboard', function (): void {
    User::factory()->create(['email' => 'doc@example.com']);

    $this->post('/login', ['email' => 'doc@example.com', 'password' => 'password'])
        ->assertRedirect('/dashboard');

    $this->assertAuthenticated();
});

it('logs a doctor in with a phone number and shows the combined label', function (): void {
    User::factory()->create(['email' => 'doc@example.com', 'phone' => '01755566677']);

    $this->withUnencryptedCookie('locale', 'en')->get('/login')->assertSee('Email or phone');

    $this->post('/login', ['email' => '+8801755566677', 'password' => 'password'])->assertRedirect('/dashboard');

    $this->assertAuthenticated();
});

it('redirects guests away from the dashboard and blocks other roles', function (): void {
    $this->get('/dashboard')->assertRedirect(route('login'));

    $this->actingAs(User::factory()->role(UserRole::Patient)->create())
        ->get('/dashboard')->assertForbidden();

    $this->seed(CatalogSeeder::class);
    $doctorUser = User::factory()->create();
    Doctor::factory()->create(['user_id' => $doctorUser->id]);

    $this->actingAs($doctorUser)->get('/dashboard')->assertOk();
});

it('logs out and returns home', function (): void {
    $this->actingAs(User::factory()->create())
        ->post('/logout')->assertRedirect(route('home'));

    $this->assertGuest();
});
