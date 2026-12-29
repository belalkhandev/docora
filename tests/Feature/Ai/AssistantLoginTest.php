<?php

use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Doctors\Models\Doctor;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

beforeEach(function (): void {
    $this->seed(CatalogSeeder::class);
    config(['docora.ai.gemini.key' => 'test-key']);
    Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['candidates' => [['content' => ['parts' => [['text' => 'Hello']]]]]])]);
});

$payload = ['messages' => [['role' => 'user', 'text' => 'I need a heart doctor']], 'locale' => 'en'];

it('blocks the chat, the voice token and tool calls for anonymous visitors', function () use ($payload): void {
    $this->postJson('/api/v1/assistant/chat', $payload)->assertUnauthorized()->assertJsonPath('code', 'login_required');
    $this->postJson('/api/v1/assistant/live-token')->assertUnauthorized()->assertJsonPath('code', 'login_required');
    $this->postJson('/api/v1/assistant/tools/call', ['name' => 'search_doctors'])->assertUnauthorized();
});

it('lets a logged in user and a logged in patient through', function () use ($payload): void {
    $this->actingAs(User::factory()->create())->postJson('/api/v1/assistant/chat', $payload)->assertOk()->assertJsonPath('data.reply', 'Hello');

    $this->flushSession();
    $this->app['auth']->forgetGuards();

    $this->withSession(['portal.phone' => '01711223344'])->postJson('/api/v1/assistant/chat', $payload)->assertOk()->assertJsonPath('data.reply', 'Hello');
});

it('shows the login link on the public pages', function (): void {
    $this->get('/')->assertOk()->assertSee(locale_route('login'));
});

it('logs a patient in with a phone code right from the assistant', function () use ($payload): void {
    sharedPatient(Doctor::factory()->create(), ['name' => 'Rahela', 'phone' => '01711223344']);

    $this->postJson('/api/v1/assistant/login/send', ['phone' => '01711223344'])->assertOk()->assertJsonPath('data.phone', '01711223344');
    $this->postJson('/api/v1/assistant/login/verify', ['code' => '000000'])->assertUnprocessable();
    $this->postJson('/api/v1/assistant/chat', $payload)->assertUnauthorized();

    $this->postJson('/api/v1/assistant/login/verify', ['code' => '123456'])->assertOk()->assertJsonPath('data.authenticated', true);
    $this->postJson('/api/v1/assistant/chat', $payload)->assertOk();
});

it('explains a wrong number in the language of the visitor', function (string $locale, string $message): void {
    $this->withHeader('Accept-Language', $locale)
        ->postJson('/api/v1/assistant/login/send', ['phone' => 'abc'])->assertJsonValidationErrors(['phone' => $message]);
})->with([['bn', 'সঠিক মোবাইল নম্বর দিন'], ['en', 'Enter a valid mobile number']]);

it('rejects a bad number and a code with no request', function (): void {
    $this->postJson('/api/v1/assistant/login/send', ['phone' => 'abc'])->assertUnprocessable();
    $this->postJson('/api/v1/assistant/login/verify', ['code' => '123456'])->assertUnprocessable();
});

it('keeps the session of the visitor when the page talks to the assistant', function (): void {
    config(['session.driver' => 'database']);
    $cookie = config('session.cookie');
    $session = $this->get('/')->assertOk()->getCookie($cookie)->getValue();

    $answer = $this->withCookie($cookie, $session)->withCredentials()->withHeader('referer', url('/'))
        ->postJson('/api/v1/assistant/login/send', ['phone' => '01711223344'])->assertOk();

    expect($answer->getCookie($cookie)->getValue())->toBe($session)
        ->and(DB::table('sessions')->where('id', $session)->exists())->toBeTrue();
});

it('gives the page a fresh token after the login, and asks only patients to log in there', function (): void {
    sharedPatient(Doctor::factory()->create(), ['name' => 'Rahela', 'phone' => '01711223344']);

    $this->postJson('/api/v1/assistant/login/send', ['phone' => '01711223344'])->assertOk();
    $token = $this->postJson('/api/v1/assistant/login/verify', ['code' => '123456'])->assertOk()->json('data.csrf_token');

    expect($token)->toBeString()->toBe(session()->token());
    $this->flushSession()->withUnencryptedCookie('locale', 'en')->get('/')->assertOk()->assertSee('Send code')->assertDontSee('Are you a doctor?');
});
