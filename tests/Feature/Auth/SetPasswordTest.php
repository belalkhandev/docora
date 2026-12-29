<?php

use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Organizations\Enums\OrgRole;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Sms\Models\SmsLog;

function invitation(string $phone): string
{
    return (string) SmsLog::query()->where('recipient', $phone)->where('kind', 'invitation')->value('body');
}

it('shows the pages to set a password in both languages', function (string $path, string $english, string $bangla): void {
    $this->get($path)->assertOk()->assertSee($english)->assertSee('<header', false)->assertSee('<footer', false);
    $this->withUnencryptedCookie('locale', 'bn')->get($path)->assertOk()->assertSee($bangla);
})->with([
    ['/forgot-password', 'Forgot password?', 'পাসওয়ার্ড ভুলে গেছেন?'],
    ['/start', 'Set your password', 'আপনার পাসওয়ার্ড ঠিক করুন'],
]);

it('leads from the login page to a new password', function (): void {
    $this->get('/login')->assertOk()->assertSee(url('/forgot-password'));
});

it('invites an assistant who then sets a password and logs in', function (): void {
    $this->seed(CatalogSeeder::class);
    $doctor = Doctor::factory()->create(['user_id' => User::factory()->create()->id]);
    $chamber = Chamber::factory()->create(['doctor_id' => $doctor->id]);

    $this->actingAs($doctor->user, 'sanctum')->postJson('/api/v1/doctor/assistants', [
        'name' => 'Rima', 'email' => 'rima@example.test', 'phone' => '+880 1712-345678', 'chamber_ids' => [$chamber->id],
    ])->assertCreated();

    expect(User::query()->where('email', 'rima@example.test')->value('phone'))->toBe('01712345678')
        ->and(invitation('01712345678'))->toEndWith(url('/start'))->not->toContain('rima@example.test');

    $this->app['auth']->forgetGuards();
    $this->postJson('/api/v1/auth/password/forgot', ['phone' => '01712345678'])->assertOk();
    preg_match('/\b\d{6}\b/', (string) SmsLog::query()->where('kind', 'verification')->latest('id')->value('body'), $code);
    $this->postJson('/api/v1/auth/password/reset', ['phone' => '01712345678', 'code' => $code[0] ?? '', 'password' => 'my-own-one', 'password_confirmation' => 'my-own-one'])->assertNoContent();
    $this->postJson('/api/v1/auth/login', ['email' => '01712345678', 'password' => 'my-own-one'])->assertOk();
});

it('tells new staff how to set a password and leaves known staff alone', function (): void {
    $owner = User::factory()->role(UserRole::Organization)->create();
    $organization = Organization::factory()->create();
    $organization->members()->create(['user_id' => $owner->id, 'role' => OrgRole::Owner]);
    User::factory()->role(UserRole::Organization)->create(['email' => 'known@example.test', 'phone' => '01755555555']);

    foreach (['new@example.test' => '01766666666', 'known@example.test' => '01755555555'] as $email => $phone) {
        $this->actingAs($owner)->post('/org/staff', ['name' => 'Staff', 'email' => $email, 'phone' => $phone, 'role' => 'reception'])->assertSessionHasNoErrors();
    }

    expect(invitation('01766666666'))->toEndWith(url('/start'))->and(invitation('01755555555'))->toBe('');
});
