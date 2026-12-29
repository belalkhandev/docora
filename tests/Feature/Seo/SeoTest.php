<?php

use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Catalog\Models\Area;
use App\Modules\Catalog\Models\City;
use Illuminate\Support\Facades\DB;

it('renders canonical, open graph and website schema on the home page', function (): void {
    $this->withUnencryptedCookie('locale', 'en')->get('/')
        ->assertOk()
        ->assertSee('<link rel="canonical" href="'.url('/').'">', false)
        ->assertDontSee('hreflang=', false)
        ->assertSee('property="og:locale" content="en_US"', false)
        ->assertSee('"@type":"WebSite"', false)
        ->assertSee('index, follow', false);
});

it('opens in English for a first visit and offers Bangla', function (): void {
    $this->get('/')
        ->assertOk()
        ->assertSee('<html lang="en"', false)
        ->assertSee('property="og:locale" content="en_US"', false)
        ->assertSee(url('/language/bn'), false);
});

it('serves the bangla home page with its own locale metadata', function (): void {
    $this->withUnencryptedCookie('locale', 'bn')->get('/')
        ->assertOk()
        ->assertSee('<html lang="bn"', false)
        ->assertSee('property="og:locale" content="bn_BD"', false)
        ->assertSee('আপনার কাছের বিশ্বস্ত ডাক্তার খুঁজুন');
});

it('serves robots.txt with the sitemap and private disallows', function (): void {
    $this->get('/robots.txt')
        ->assertOk()
        ->assertSee('Disallow: /dashboard')
        ->assertSee('Sitemap: '.url('/sitemap.xml'));
});

it('detects the api locale from Accept-Language', function (): void {
    $this->withHeader('Accept-Language', 'bn')->postJson('/api/v1/auth/login', [])
        ->assertUnprocessable();

    expect(app()->getLocale())->toBe('bn');
});

it('assumes English for api requests without Accept-Language', function (): void {
    $this->postJson('/api/v1/auth/login', [])->assertUnprocessable();

    expect(app()->getLocale())->toBe('en');
});

it('switches language by cookie without changing the url', function (): void {
    $this->get('/')->assertOk()->assertSee('<html lang="en"', false);

    $this->withHeader('referer', url('/doctors?q=a'))
        ->get('/language/bn')
        ->assertRedirect('/doctors?q=a')
        ->assertCookie('locale', 'bn', false);

    $this->withUnencryptedCookie('locale', 'bn')->get('/')->assertOk()->assertSee('<html lang="bn"', false)->assertSee('og:locale" content="bn_BD"', false);
    $this->get('/language/fr')->assertNotFound();
    $this->get('/bn/doctors')->assertRedirect('/doctors')->assertStatus(301);
    $this->get('/en/doctors')->assertRedirect('/doctors')->assertStatus(301);
});

it('serves the service pages from the header menu and filters hospitals by department', function (): void {
    $this->seed(CatalogSeeder::class);

    $row = fn (string $slug, string $name, array $departments): array => [
        'slug' => $slug, 'name' => $name, 'ownership' => 'Private', 'featured' => false, 'address' => 'Road 1',
        'phone' => '029999999', 'about' => 'About', 'departments' => json_encode($departments),
        'city_id' => City::query()->value('id'), 'area_id' => Area::query()->value('id'),
        'created_at' => now(), 'updated_at' => now(),
    ];

    DB::table('hospitals')->insert([
        $row('icu-care', 'ICU Care Hospital', ['Critical Care', 'Emergency']),
        $row('plain-care', 'Plain Care Hospital', ['Medicine']),
    ]);

    $this->withUnencryptedCookie('locale', 'en')->get('/services/icu')
        ->assertOk()
        ->assertSee('ICU Care Hospital')
        ->assertDontSee('Plain Care Hospital');

    $this->get('/services/mri')->assertOk()->assertSee('No hospitals are listed for this service yet.');
    $this->get('/services/ambulance')->assertOk()->assertSee('Emergency transport to the nearest hospital.');
    $this->get('/services/blood')->assertOk()->assertSee('blood bank');
    $this->get('/services/unknown')->assertNotFound();
    $this->get('/sitemap-pages.xml')->assertSee(route('services.show', 'icu'), false);
});
