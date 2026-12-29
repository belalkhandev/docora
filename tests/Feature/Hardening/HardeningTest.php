<?php

use App\Modules\Seo\Models\Redirect;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;

it('sends security headers on web and api responses', function (): void {
    $this->get('/')->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('X-Frame-Options', 'SAMEORIGIN')->assertHeader('Referrer-Policy');
    $this->getJson('/api/v1/specialties')->assertHeader('X-Content-Type-Options', 'nosniff');
});

it('serves styled 404 pages for the website and json for the api', function (): void {
    $this->withUnencryptedCookie('locale', 'bn')->get('/definitely-missing')->assertNotFound()->assertSee('পৃষ্ঠাটি খুঁজে পাওয়া যায়নি');
    $this->get('/bn/definitely-missing')->assertRedirect('/definitely-missing')->assertStatus(301);
    $this->getJson('/api/v1/definitely-missing')->assertNotFound()->assertJsonStructure(['message']);
});

it('redirects moved urls permanently and caches the lookup', function (): void {
    Cache::flush();

    $this->artisan('seo:redirect', ['from' => '/doctors/old-slug', 'to' => '/doctors/new-slug'])->assertSuccessful();

    $this->get('/doctors/old-slug')->assertRedirect('/doctors/new-slug')->assertStatus(301);
    expect(Redirect::query()->count())->toBe(1);

    $this->artisan('seo:redirect', ['from' => '/doctors/old-slug', 'to' => '/doctors/newer-slug', '--status' => 302]);
    $this->get('/doctors/old-slug')->assertRedirect('/doctors/newer-slug')->assertStatus(302);
    expect(Redirect::query()->count())->toBe(1);
});

it('serves the openapi specification for the mobile team', function (): void {
    $response = $this->get('/api/v1/openapi.yaml')->assertOk();

    expect($response->headers->get('Content-Type'))->toContain('yaml')
        ->and($response->getContent())->toContain('openapi: 3.0.3')->toContain('/doctor/rx/prescriptions/{id}/finalize');
});

it('schedules the queue worker and pruning tasks', function (): void {
    Artisan::call('schedule:list');

    expect(Artisan::output())->toContain('queue:work')->toContain('sanctum:prune-expired');
});

it('limits sensitive endpoints', function (): void {
    foreach (range(1, 10) as $ignored) {
        $this->postJson('/api/v1/auth/login', ['email' => 'nobody@example.com', 'password' => 'wrong-password']);
    }

    $this->postJson('/api/v1/auth/login', ['email' => 'nobody@example.com', 'password' => 'wrong-password'])->assertStatus(429);
});
