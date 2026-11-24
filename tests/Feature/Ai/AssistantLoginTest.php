<?php

declare(strict_types=1);

use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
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

it('shows the patient login link on the public pages', function (): void {
    $this->get('/')->assertOk()->assertSee('/patient/login', false);
});
