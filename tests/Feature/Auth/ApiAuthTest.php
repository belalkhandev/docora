<?php

declare(strict_types=1);

use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;

it('registers a patient and returns a bearer token', function (): void {
    $response = $this->postJson('/api/v1/auth/register', [
        'name' => 'Rahim Uddin',
        'email' => 'rahim@example.com',
        'phone' => '01712345678',
        'password' => 'secret-pass',
        'password_confirmation' => 'secret-pass',
        'device_name' => 'pixel',
    ]);

    $response->assertCreated()
        ->assertJsonPath('data.token_type', 'Bearer')
        ->assertJsonPath('data.user.role', 'patient')
        ->assertJsonStructure(['data' => ['token', 'user' => ['id', 'name', 'email', 'phone', 'role']]]);
});

it('rejects invalid registration payloads', function (): void {
    $this->postJson('/api/v1/auth/register', ['email' => 'nope'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name', 'email', 'phone', 'password']);
});

it('logs in with valid credentials and reads the profile with the token', function (): void {
    User::factory()->role(UserRole::Patient)->create(['email' => 'a@example.com']);

    $token = $this->postJson('/api/v1/auth/login', ['email' => 'a@example.com', 'password' => 'password'])
        ->assertOk()
        ->json('data.token');

    $this->withToken($token)->getJson('/api/v1/auth/me')
        ->assertOk()
        ->assertJsonPath('data.email', 'a@example.com');
});

it('rejects wrong passwords and inactive users', function (): void {
    User::factory()->create(['email' => 'a@example.com']);
    User::factory()->inactive()->create(['email' => 'b@example.com']);

    $this->postJson('/api/v1/auth/login', ['email' => 'a@example.com', 'password' => 'wrong'])
        ->assertUnprocessable()->assertJsonValidationErrors('email');

    $this->postJson('/api/v1/auth/login', ['email' => 'b@example.com', 'password' => 'password'])
        ->assertUnprocessable()->assertJsonValidationErrors('email');
});

it('requires authentication for protected endpoints and revokes tokens on logout', function (): void {
    $this->getJson('/api/v1/auth/me')->assertUnauthorized();

    User::factory()->create(['email' => 'a@example.com']);
    $token = $this->postJson('/api/v1/auth/login', ['email' => 'a@example.com', 'password' => 'password'])->json('data.token');

    $this->withToken($token)->postJson('/api/v1/auth/logout')->assertNoContent();

    expect(User::first()->tokens()->count())->toBe(0);
});
