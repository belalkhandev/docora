<?php

use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Mail\VerificationCodeMail;
use App\Modules\Auth\Models\User;
use App\Modules\Sms\Models\SmsLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;

function registerDoctor(): array
{
    Mail::fake();

    test()->post('/register', [
        'title' => 'Dr.',
        'full_name' => 'Nadia Karim',
        'email' => 'nadia@example.com',
        'phone' => '01912345678',
        'gender' => 'female',
        'doctor_type' => 'medical',
        'registration_number' => 'A-1234',
        'password' => 'secret-pass',
        'password_confirmation' => 'secret-pass',
    ])->assertRedirect('/register/verify');

    $emailCode = null;
    Mail::assertSent(VerificationCodeMail::class, function (VerificationCodeMail $mail) use (&$emailCode): bool {
        $emailCode = $mail->code;

        return true;
    });

    preg_match('/code: (\d{6})/', (string) SmsLog::query()->latest('id')->value('body'), $match);

    return [$emailCode, $match[1] ?? null];
}

it('sends the same single code to the email and the phone', function (): void {
    [$emailCode, $phoneCode] = registerDoctor();

    expect($emailCode)->toMatch('/^\d{6}$/')
        ->and($phoneCode)->toBe($emailCode)
        ->and(SmsLog::query()->where('recipient', '01912345678')->where('kind', 'verification')->exists())->toBeTrue();
});

it('keeps the dashboard locked until the code is entered, then verifies both', function (): void {
    [$code] = registerDoctor();

    $this->get('/dashboard')->assertRedirect('/register/verify');
    $this->withUnencryptedCookie('locale', 'en')->get('/register/verify')->assertOk()->assertSee('Verify your account');

    $this->post('/register/verify', ['code' => $code])->assertRedirect('/dashboard');
    $this->get('/dashboard')->assertRedirect('/dashboard/profile');
    $this->get('/dashboard/profile')->assertOk();

    $user = User::query()->where('email', 'nadia@example.com')->first();

    expect($user->email_verified_at)->not->toBeNull()
        ->and($user->phone_verified_at)->not->toBeNull();
});

it('rejects a wrong or incomplete code and blocks after too many attempts', function (): void {
    [$code] = registerDoctor();
    $wrong = $code === '000000' ? '111111' : '000000';

    $this->post('/register/verify', ['code' => $wrong])->assertSessionHasErrors('code');
    $this->post('/register/verify', ['code' => '123'])->assertSessionHasErrors('code');

    foreach (range(1, 5) as $ignored) {
        $this->post('/register/verify', ['code' => $wrong]);
    }

    $this->post('/register/verify', ['code' => $code])->assertSessionHasErrors('code');
    expect(User::query()->where('email', 'nadia@example.com')->first()->hasVerifiedContacts())->toBeFalse();
});

it('limits how often a new code can be requested', function (): void {
    registerDoctor();

    $this->post('/register/verify/resend')->assertSessionHasErrors('code');
});

it('does not lock out doctors who are already verified', function (): void {
    $this->actingAs(User::factory()->role(UserRole::Doctor)->create());

    $this->get('/register/verify')->assertRedirect('/dashboard');
});

it('verifies through the api with a bearer token', function (): void {
    [$code] = registerDoctor();
    $user = User::query()->where('email', 'nadia@example.com')->first();
    Auth::guard('web')->logout();
    Sanctum::actingAs($user);

    $this->postJson('/api/v1/auth/verify', ['code' => $code === '000000' ? '111111' : '000000'])
        ->assertUnprocessable()->assertJsonValidationErrors('code');

    $this->postJson('/api/v1/auth/verify', ['code' => $code])
        ->assertOk()->assertJsonPath('data.user.contacts_verified', true)->assertJsonPath('data.redirect', '/dashboard');

    expect($user->fresh()->hasVerifiedContacts())->toBeTrue();
});

it('limits api resend requests and reports the wait', function (): void {
    registerDoctor();
    Sanctum::actingAs(User::query()->where('email', 'nadia@example.com')->first());

    $this->postJson('/api/v1/auth/verify/resend')->assertUnprocessable()->assertJsonValidationErrors('code');
});

it('signs a browser in through the api and returns where to go next', function (): void {
    Mail::fake();
    $payload = [
        'title' => 'Dr.', 'full_name' => 'Nadia Karim', 'email' => 'nadia@example.com', 'phone' => '01912345678', 'gender' => 'female',
        'doctor_type' => 'medical', 'registration_number' => 'A-1234', 'password' => 'secret-pass', 'password_confirmation' => 'secret-pass',
    ];

    $this->postJson('/api/v1/doctor/register', $payload, ['Origin' => 'http://localhost'])
        ->assertCreated()->assertJsonPath('data.redirect', url('/register/verify'))->assertJsonMissingPath('data.token');

    $this->assertAuthenticated();
    $this->postJson('/logout');
});
