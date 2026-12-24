<?php

it('shows each policy in both languages with a way to contact us', function (string $path, string $locale, string $title): void {
    $this->withUnencryptedCookie('locale', $locale)
        ->get($path)
        ->assertOk()
        ->assertSee('lang="'.$locale.'"', false)
        ->assertSee('<h1', false)
        ->assertSee($title)
        ->assertSee('href="mailto:'.config('docora.site.support_email').'"', false);
})->with([
    ['/privacy-policy', 'bn', 'গোপনীয়তা নীতি'],
    ['/privacy-policy', 'en', 'Privacy policy'],
    ['/refund-policy', 'bn', 'রিফান্ড নীতি'],
    ['/refund-policy', 'en', 'Refund policy'],
]);

it('keeps both languages of a policy in step', function (string $policy): void {
    $shape = fn (string $locale): array => array_map(
        fn (array $section): array => [count($section['text'] ?? []), count($section['list'] ?? [])],
        trans("site::{$policy}", [], $locale)['sections'],
    );

    expect($shape('bn'))->toBe($shape('en'));
})->with(['privacy', 'refund']);

it('links the policies from the footer and the sitemap', function (string $path): void {
    $this->get('/')->assertOk()->assertSee('href="'.url($path).'"', false);
    $this->get('/sitemap-pages.xml')->assertOk()->assertSee('<loc>'.url($path).'</loc>', false);
})->with(['/privacy-policy', '/refund-policy']);
