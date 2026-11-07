<?php

declare(strict_types=1);

use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Catalog\Models\Area;
use App\Modules\Catalog\Models\Specialty;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Actions\SyncDoctorIndexAction;
use App\Modules\Doctors\Models\Doctor;
use Illuminate\Support\Facades\Http;

beforeEach(function (): void {
    $this->seed(CatalogSeeder::class);
    config(['docora.ai.key' => null]);

    foreach (['neurology' => 'dr-neuro', 'medicine' => 'dr-gp'] as $specialty => $slug) {
        $doctor = Doctor::factory()->create(['slug' => $slug, 'specialty_id' => Specialty::query()->where('slug', $specialty)->value('id')]);
        Chamber::factory()->create(['doctor_id' => $doctor->id, 'area_id' => Area::query()->value('id')]);
        app(SyncDoctorIndexAction::class)->handle($doctor);
    }
});

it('suggests a specialty and doctors with the rule engine when no api key is set', function (): void {
    $this->postJson('/api/v1/ai/symptoms', ['symptoms' => 'I have had a severe headache and dizziness for three days'])
        ->assertOk()
        ->assertJsonPath('data.specialty.slug', 'neurology')
        ->assertJsonPath('data.urgency', 'soon')
        ->assertJsonPath('data.source', 'rules')
        ->assertJsonPath('data.doctors.0.slug', 'dr-neuro');
});

it('flags emergencies and falls back to general medicine', function (): void {
    $this->postJson('/api/v1/ai/symptoms', ['symptoms' => 'I think my father is having a stroke, he is unconscious'])
        ->assertOk()->assertJsonPath('data.urgency', 'emergency');

    $this->postJson('/api/v1/ai/symptoms', ['symptoms' => 'I just feel generally unwell and tired lately'])
        ->assertOk()->assertJsonPath('data.specialty.slug', 'medicine');
});

it('validates symptom input', function (): void {
    $this->postJson('/api/v1/ai/symptoms', ['symptoms' => 'short'])->assertUnprocessable()->assertJsonValidationErrors('symptoms');
});

it('uses claude when configured and validates its answer', function (): void {
    config(['docora.ai.key' => 'test-key']);

    Http::fake(['api.anthropic.com/*' => Http::response(['content' => [['type' => 'text', 'text' => 'Here you go: {"specialty":"Neurology","summary":"Likely a tension headache.","urgency":"routine","advice":["Rest well","Hydrate"]}']]])]);

    $this->postJson('/api/v1/ai/symptoms', ['symptoms' => 'Mild headache after long screen time every evening'])
        ->assertOk()
        ->assertJsonPath('data.source', 'ai')
        ->assertJsonPath('data.summary', 'Likely a tension headache.')
        ->assertJsonPath('data.advice.1', 'Hydrate');

    Http::assertSent(fn ($request) => $request->hasHeader('x-api-key', 'test-key') && str_contains($request['system'], 'untrusted'));
});

it('falls back to rules when claude errors or answers with an unknown specialty', function (): void {
    config(['docora.ai.key' => 'test-key']);

    Http::fake(['api.anthropic.com/*' => Http::response(['content' => [['type' => 'text', 'text' => '{"specialty":"Astrology","summary":"x","urgency":"routine","advice":[]}']]])]);
    $this->postJson('/api/v1/ai/symptoms', ['symptoms' => 'Terrible headache and numbness in my left arm'])->assertOk()->assertJsonPath('data.source', 'rules');

    Http::fake(['api.anthropic.com/*' => Http::response('boom', 500)]);
    $this->postJson('/api/v1/ai/symptoms', ['symptoms' => 'Terrible headache and numbness in my left arm'])->assertOk()->assertJsonPath('data.source', 'rules');
});

it('renders the assistant page and returns exchange html for questions', function (): void {
    $this->withUnencryptedCookie('locale', 'en')->get('/ai-assistant')->assertOk()->assertSee('Which doctor should you see?')->assertSee('index, follow', false);

    $html = $this->withCredentials()->withUnencryptedCookie('locale', 'en')->postJson('/ai-assistant', ['symptoms' => 'Persistent headache and dizziness since last week'])
        ->assertOk()
        ->json('html');

    expect($html)->toContain('Neurology')->toContain('Suggested specialty')->toContain('doctors you can book');

    $this->withCredentials()->withUnencryptedCookie('locale', 'en')->postJson('/ai-assistant', ['symptoms' => 'short'])->assertUnprocessable();
    $this->get('/ai-assistant')->assertOk();
});
