<?php

declare(strict_types=1);

use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Auth\Support\PhoneNumber;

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

it('logs in with a phone number in any common format', function (string $typed): void {
    User::factory()->role(UserRole::Patient)->create(['email' => 'p@example.com', 'phone' => '01712345678']);

    $this->postJson('/api/v1/auth/login', ['email' => $typed, 'password' => 'password'])
        ->assertOk()
        ->assertJsonPath('data.user.email', 'p@example.com');
})->with(['01712345678', '+8801712345678', '8801712345678', '+880 1712-345678', ' 01712345678 ']);

it('finds a user stored with the country code from a local number', function (): void {
    User::factory()->role(UserRole::Patient)->create(['email' => 'c@example.com', 'phone' => '+8801812345678']);

    $this->postJson('/api/v1/auth/login', ['email' => '01812345678', 'password' => 'password'])->assertOk();
});

it('rejects an unknown phone or a wrong password with the same message', function (): void {
    User::factory()->role(UserRole::Patient)->create(['email' => 'p@example.com', 'phone' => '01712345678']);

    $unknown = $this->postJson('/api/v1/auth/login', ['email' => '01999999999', 'password' => 'password'])->assertUnprocessable();
    $wrong = $this->postJson('/api/v1/auth/login', ['email' => '01712345678', 'password' => 'nope'])->assertUnprocessable();

    expect($unknown->json('errors.email'))->toBe($wrong->json('errors.email'));
});

it('does not treat free text as a phone number', function (): void {
    $this->postJson('/api/v1/auth/login', ['email' => 'abc', 'password' => 'password'])->assertUnprocessable();
    $this->postJson('/api/v1/auth/login', ['email' => '', 'password' => 'password'])->assertUnprocessable()->assertJsonValidationErrors('email');
});

it('builds every spelling of a Bangladeshi number', function (): void {
    expect(PhoneNumber::variants('+880 1712-345678'))
        ->toContain('01712345678', '8801712345678', '+8801712345678')
        ->and(PhoneNumber::variants('abc'))->toBe(['abc']);
});
