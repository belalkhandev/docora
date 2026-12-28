<?php

use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Sms\Contracts\SmsGateway;
use Illuminate\Support\Facades\Hash;

beforeEach(function (): void {
    $this->sent = new ArrayObject;
    $this->app->instance(SmsGateway::class, new class($this->sent) implements SmsGateway
    {
        public function __construct(private ArrayObject $sent) {}

        public function send(string $recipient, string $message, bool $masking = true): void
        {
            $this->sent[] = $message;
        }
    });
});

function resetCode(ArrayObject $sent): string
{
    preg_match('/\b\d{6}\b/', $sent[count($sent) - 1], $match);

    return $match[0];
}

function resetBody(string $code, array $overrides = []): array
{
    return ['phone' => '01712345678', 'code' => $code, 'password' => 'new-password', 'password_confirmation' => 'new-password', ...$overrides];
}

it('sets a new password with the sms code and signs out every device', function (UserRole $role): void {
    $this->freezeSecond();
    $user = User::factory()->role($role)->create(['phone' => '+8801712345678']);
    $user->createToken('old phone');

    $this->postJson('/api/v1/auth/password/forgot', ['phone' => '01712345678'])->assertOk()->assertJsonPath('data.resend_in', 60);
    $code = resetCode($this->sent);

    $this->postJson('/api/v1/auth/password/reset', resetBody($code))->assertNoContent();

    expect(Hash::check('new-password', $user->refresh()->password))->toBeTrue()
        ->and($user->tokens()->count())->toBe(0);

    $this->postJson('/api/v1/auth/password/reset', resetBody($code))->assertJsonValidationErrors('code');
})->with(['doctor' => UserRole::Doctor, 'assistant' => UserRole::Assistant, 'organization' => UserRole::Organization]);

it('answers the same but sends nothing when the number cannot be reset', function (?array $account): void {
    $this->freezeSecond();
    if ($account !== null) {
        User::factory()->create(['phone' => '01712345678', ...$account]);
    }

    $this->postJson('/api/v1/auth/password/forgot', ['phone' => '01712345678'])->assertOk()->assertJsonPath('data.resend_in', 60);

    expect($this->sent)->toHaveCount(0);
})->with([
    'no account' => [null],
    'admin' => [['role' => UserRole::Admin]],
    'closed account' => [['is_active' => false]],
]);

it('does not send a second code within a minute', function (): void {
    User::factory()->create(['phone' => '01712345678']);

    $this->postJson('/api/v1/auth/password/forgot', ['phone' => '01712345678'])->assertOk();
    $this->postJson('/api/v1/auth/password/forgot', ['phone' => '01712345678'])->assertOk();

    expect($this->sent)->toHaveCount(1);
});

it('keeps the old password when the code or the new password is wrong', function (): void {
    $user = User::factory()->create(['phone' => '01712345678']);
    $old = $user->password;
    $this->postJson('/api/v1/auth/password/forgot', ['phone' => '01712345678'])->assertOk();
    $code = resetCode($this->sent);

    $this->postJson('/api/v1/auth/password/reset', resetBody($code === '111111' ? '222222' : '111111'))->assertJsonValidationErrors('code');
    $this->postJson('/api/v1/auth/password/reset', resetBody($code, ['password_confirmation' => 'different']))->assertJsonValidationErrors('password');
    $this->postJson('/api/v1/auth/password/forgot', ['phone' => '123'])->assertJsonValidationErrors('phone');

    expect($user->refresh()->password)->toBe($old);
});
