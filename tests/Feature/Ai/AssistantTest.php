<?php

declare(strict_types=1);

use App\Modules\Ai\Assistant\AiSettings;
use App\Modules\Ai\Assistant\Tools\ToolContext;
use App\Modules\Ai\Assistant\Tools\ToolRegistry;
use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Catalog\Models\Area;
use App\Modules\Catalog\Models\Specialty;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Actions\SyncDoctorIndexAction;
use App\Modules\Doctors\Enums\DoctorStatus;
use App\Modules\Doctors\Models\Doctor;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

function assistantDoctor(string $specialty = 'cardiology', string $area = 'dhanmondi', array $attributes = []): Doctor
{
    $doctor = Doctor::factory()->create([
        'specialty_id' => Specialty::query()->where('slug', $specialty)->value('id'),
        'status' => DoctorStatus::Published,
        ...$attributes,
    ]);

    Chamber::factory()->create(['doctor_id' => $doctor->id, 'area_id' => Area::query()->where('slug', $area)->value('id')]);
    app(SyncDoctorIndexAction::class)->handle($doctor);

    return $doctor;
}

function tool(string $name, array $arguments = [], string $locale = 'en'): array
{
    app()->setLocale($locale);

    return app(ToolRegistry::class)->call($name, $arguments, new ToolContext($locale))->toArray();
}

beforeEach(function (): void {
    $this->seed(CatalogSeeder::class);
    Cache::flush();
    config(['docora.ai.gemini.key' => 'test-key']);
    $this->actingAs(User::factory()->create());
});

it('exposes the tools with valid descriptors and gemini declarations', function (): void {
    $registry = app(ToolRegistry::class);

    expect($registry->names())->toBe(['list_specialties', 'suggest_specialty', 'search_areas', 'search_doctors', 'get_doctor', 'check_availability', 'navigate']);

    foreach ($registry->declarations() as $declaration) {
        expect($declaration)->toHaveKeys(['name', 'description']);

        if (isset($declaration['parameters'])) {
            expect($declaration['parameters']['type'])->toBe('OBJECT');
        }
    }
});

it('finds doctors by specialty and area in english and bangla', function (): void {
    $doctor = assistantDoctor();
    assistantDoctor('dermatology', 'gulshan');

    $english = tool('search_doctors', ['specialty' => 'Cardiology', 'location' => 'Dhanmondi']);
    expect($english['result']['total_matches'])->toBe(1)
        ->and($english['cards'][0]['slug'])->toBe($doctor->slug)
        ->and($english['cards'][0]['accepting_appointments'])->toBeTrue()
        ->and($english['cards'][0]['booking_url'])->toContain("/doctors/{$doctor->slug}/book");

    $bangla = tool('search_doctors', ['location' => 'ধানমন্ডি', 'specialty' => 'cardiology'], 'bn');
    expect($bangla['cards'])->toHaveCount(1);

    expect(tool('search_doctors', ['location' => 'Dhaka'])['result']['total_matches'])->toBe(2);
});

it('reports unknown places and specialties so the model can recover', function (): void {
    expect(tool('search_doctors', ['location' => 'Atlantis'])['result']['error'])->toBe('location_not_found')
        ->and(tool('search_doctors', ['specialty' => 'Quantum healing'])['result']['error'])->toBe('specialty_not_found');
});

it('hides unpublished doctors from the tools', function (): void {
    $doctor = assistantDoctor(attributes: ['status' => DoctorStatus::Pending]);

    expect(tool('search_doctors', ['specialty' => 'cardiology'])['cards'])->toBe([])
        ->and(tool('get_doctor', ['slug' => $doctor->slug])['result']['error'])->toBe('doctor_not_found');
});

it('searches areas and suggests a specialty with emergency flagging', function (): void {
    $places = tool('search_areas', ['query' => 'dhaka'])['result']['places'];
    expect(collect($places)->pluck('type')->unique()->sort()->values()->all())->toBe(['area', 'city']);

    $suggestion = tool('suggest_specialty', ['symptoms' => 'I have severe chest pain'])['result'];
    expect($suggestion['specialty'])->toBe('Cardiology')->and($suggestion['urgency'])->toBe('emergency')->and($suggestion['emergency_number'])->toBe('999');
});

it('returns a profile and checks availability with a booking link', function (): void {
    $doctor = assistantDoctor();

    $profile = tool('get_doctor', ['slug' => $doctor->slug]);
    expect($profile['result']['chambers'])->toHaveCount(1)->and($profile['cards'][0]['profile_url'])->toContain($doctor->slug);

    $availability = tool('check_availability', ['slug' => $doctor->slug])['result'];
    expect($availability['open_for_appointments'])->toBeTrue()
        ->and($availability['chambers'][0]['available_dates'])->not->toBeEmpty()
        ->and($availability['chambers'][0]['booking_url'])->toContain('?chamber=');
});

it('builds only internal navigation links', function (): void {
    $doctor = assistantDoctor();

    $profile = tool('navigate', ['page' => 'doctor_profile', 'slug' => $doctor->slug]);
    expect($profile['actions'][0])->toMatchArray(['type' => 'navigate', 'page' => 'doctor_profile'])
        ->and($profile['actions'][0]['url'])->toStartWith(url('/'));

    expect(tool('navigate', ['page' => 'booking', 'slug' => $doctor->slug])['actions'][0]['url'])->toContain('/book')
        ->and(tool('navigate', ['page' => 'specialty', 'specialty' => 'Cardiology'])['actions'][0]['url'])->toContain('/specialties/cardiology')
        ->and(tool('navigate', ['page' => 'doctor_profile', 'slug' => 'nobody'])['result']['error'])->toBe('doctor_not_found')
        ->and(tool('navigate', ['page' => 'https://evil.test'])['result']['error'])->toBe('unknown_page');
});

it('answers a chat turn by letting the model call tools', function (): void {
    $doctor = assistantDoctor();

    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::sequence()
            ->push(['candidates' => [['content' => ['parts' => [['functionCall' => ['name' => 'search_doctors', 'args' => ['specialty' => 'Cardiology', 'location' => 'Dhanmondi']]]]]]]])
            ->push(['candidates' => [['content' => ['parts' => [['text' => 'I found a cardiologist in Dhanmondi.']]]]]]),
    ]);

    $this->postJson('/api/v1/assistant/chat', ['messages' => [['role' => 'user', 'text' => 'I need a heart doctor in Dhanmondi']], 'locale' => 'en'])
        ->assertOk()
        ->assertJsonPath('data.reply', 'I found a cardiologist in Dhanmondi.')
        ->assertJsonPath('data.cards.0.slug', $doctor->slug);

    Http::assertSentCount(2);
    Http::assertSent(fn ($request) => $request->hasHeader('x-goog-api-key', 'test-key') && str_contains($request->url(), ':generateContent'));
});

it('collects navigation actions from tool calls', function (): void {
    $doctor = assistantDoctor();

    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::sequence()
            ->push(['candidates' => [['content' => ['parts' => [['functionCall' => ['name' => 'navigate', 'args' => ['page' => 'booking', 'slug' => $doctor->slug]]]]]]]])
            ->push(['candidates' => [['content' => ['parts' => [['text' => 'Opening the booking page.']]]]]]),
    ]);

    $this->postJson('/api/v1/assistant/chat', ['messages' => [['role' => 'user', 'text' => 'book her']]])
        ->assertOk()->assertJsonPath('data.actions.0.type', 'navigate');
});

it('respects the admin switches and a missing api key', function (): void {
    $payload = ['messages' => [['role' => 'user', 'text' => 'hello']]];

    app(AiSettings::class)->update(['text_enabled' => false, 'voice_enabled' => false]);
    $this->postJson('/api/v1/assistant/chat', $payload)->assertForbidden();

    app(AiSettings::class)->update(['text_enabled' => true]);
    config(['docora.ai.gemini.key' => '']);
    $this->postJson('/api/v1/assistant/chat', $payload)->assertStatus(503);

    $this->postJson('/api/v1/assistant/chat', ['messages' => [['role' => 'system', 'text' => 'x']]])->assertUnprocessable();
});

it('serves a minimal mcp server over the same tools', function (): void {
    $doctor = assistantDoctor();

    $this->postJson('/api/v1/assistant/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'initialize'])
        ->assertOk()->assertJsonPath('result.serverInfo.name', 'docora');

    $this->postJson('/api/v1/assistant/mcp', ['jsonrpc' => '2.0', 'id' => 2, 'method' => 'tools/list'])
        ->assertOk()->assertJsonCount(7, 'result.tools');

    $this->postJson('/api/v1/assistant/mcp', ['jsonrpc' => '2.0', 'id' => 3, 'method' => 'tools/call', 'params' => ['name' => 'search_doctors', 'arguments' => ['specialty' => 'cardiology']]])
        ->assertOk()->assertJsonPath('result.isError', false)->assertJsonPath('result.structuredContent.doctors.0.slug', $doctor->slug);

    $this->postJson('/api/v1/assistant/mcp', ['jsonrpc' => '2.0', 'id' => 4, 'method' => 'nope'])->assertJsonPath('error.code', -32601);
    $this->postJson('/api/v1/assistant/mcp', ['jsonrpc' => '2.0', 'method' => 'notifications/initialized'])->assertStatus(202);
});

it('hands out a live voice token only when voice is on', function (): void {
    $this->postJson('/api/v1/assistant/live-token')->assertForbidden();

    app(AiSettings::class)->update(['voice_enabled' => true, 'voice' => 'Puck']);
    Http::fake(['generativelanguage.googleapis.com/v1alpha/auth_tokens' => Http::response(['name' => 'auth_tokens/abc123'])]);

    $this->postJson('/api/v1/assistant/live-token')
        ->assertOk()
        ->assertJsonPath('data.token', 'auth_tokens/abc123')
        ->assertJsonPath('data.voice', 'Puck')
        ->assertJsonStructure(['data' => ['model', 'system_instruction', 'tools']]);

    Http::assertSent(fn ($request) => $request['uses'] === 1);
});

it('lets admins manage the assistant and keeps others out', function (): void {
    $admin = User::factory()->role(UserRole::Admin)->create();

    $this->actingAs(User::factory()->role(UserRole::Doctor)->create())->get('/admin/ai')->assertForbidden();

    $this->actingAs($admin)->get('/admin/ai')->assertInertia(fn (Assert $page) => $page
        ->component('Admin/Ai/Index')->has('voices.Kore')->where('tools.0.name', fn (string $name): bool => $name !== '')->has('endpoints', 3));

    $this->actingAs($admin)->put('/admin/ai', [
        'voice' => 'Charon', 'assistant_name' => 'Shefa', 'text_model' => 'gemini-2.5-flash', 'live_model' => 'live-x',
        'max_results' => 3, 'greeting_en' => 'Hello', 'greeting_bn' => 'হ্যালো', 'enabled' => '1', 'voice_enabled' => '1',
    ])->assertRedirect();

    $settings = app(AiSettings::class);
    expect($settings->get('voice'))->toBe('Charon')
        ->and($settings->get('assistant_name'))->toBe('Shefa')
        ->and($settings->textEnabled())->toBeFalse()
        ->and($settings->voiceEnabled())->toBeTrue()
        ->and($settings->publicConfig('bn')['greeting'])->toBe('হ্যালো');

    $this->actingAs($admin)->put('/admin/ai', ['voice' => 'NotAVoice'])->assertSessionHasErrors('voice');
});

it('shows the chat widget only when it is enabled and configured', function (): void {
    $this->get('/')->assertOk()->assertSee('assistantWidget(', false)->assertSee('\\u0022voice\\u0022:false', false);

    app(AiSettings::class)->update(['voice_enabled' => true, 'assistant_name' => 'Shefa']);
    $this->get('/')->assertSee('\\u0022voice\\u0022:true', false)->assertSee('Shefa');

    app(AiSettings::class)->update(['enabled' => false]);
    $this->get('/')->assertDontSee('assistantWidget(', false);

    app(AiSettings::class)->update(['enabled' => true]);
    config(['docora.ai.gemini.key' => '']);
    $this->get('/')->assertDontSee('assistantWidget(', false);
});

it('renders the widget in bangla with localized suggestions', function (): void {
    $this->withUnencryptedCookie('locale', 'bn')->get('/')->assertSee('এআই-কে জিজ্ঞেস করুন')->assertSee('আমার বুকে ব্যথা');
});
