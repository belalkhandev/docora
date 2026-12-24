<?php

it('shows the support email on the contact page in both languages', function (string $locale, string $title): void {
    $this->withUnencryptedCookie('locale', $locale)
        ->get('/contact')
        ->assertOk()
        ->assertSee('lang="'.$locale.'"', false)
        ->assertSee($title)
        ->assertSee('href="mailto:support@docora.com.bd"', false);
})->with([
    'bangla' => ['bn', 'যোগাযোগ করুন'],
    'english' => ['en', 'Contact us'],
]);

it('opens each help topic with an encoded email subject', function (): void {
    $this->withUnencryptedCookie('locale', 'en')
        ->get('/contact')
        ->assertOk()
        ->assertSee('href="mailto:support@docora.com.bd?subject=Help%20with%20an%20appointment"', false)
        ->assertSee('href="mailto:support@docora.com.bd?subject=Report%20a%20problem"', false);
});

it('links to the contact page and support email from the landing page', function (): void {
    $this->get('/')
        ->assertOk()
        ->assertSee('href="'.url('/contact').'"', false)
        ->assertSee('href="mailto:support@docora.com.bd"', false);
});

it('lists the contact page in the sitemap', function (): void {
    $this->get('/sitemap-pages.xml')->assertOk()->assertSee('<loc>'.url('/contact').'</loc>', false);
});
