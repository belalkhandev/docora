<?php

declare(strict_types=1);

it('renders canonical, hreflang, open graph and website schema on the home page', function (): void {
    $this->get('/en')
        ->assertOk()
        ->assertSee('<link rel="canonical" href="'.url('/en').'">', false)
        ->assertSee('hreflang="bn" href="'.url('/').'"', false)
        ->assertSee('hreflang="x-default"', false)
        ->assertSee('property="og:locale" content="en_US"', false)
        ->assertSee('"@type":"WebSite"', false)
        ->assertSee('index, follow', false);
});

it('serves the bangla home page with its own locale metadata', function (): void {
    $this->get('/')
        ->assertOk()
        ->assertSee('lang="bn"', false)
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
