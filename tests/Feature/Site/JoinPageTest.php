<?php

declare(strict_types=1);

it('shows the join as doctor page with plan and sms prices in english', function (): void {
    $this->withUnencryptedCookie('locale', 'en')
        ->get('/join-as-doctor')
        ->assertOk()
        ->assertSee('lang="en"', false)
        ->assertSee('Join as a doctor')
        ->assertSee('৳2,000')
        ->assertSee('৳500')
        ->assertSee('৳1,500')
        ->assertSee('৳0.50')
        ->assertSee('৳1.00')
        ->assertSee('Email is free')
        ->assertSee('Works offline')
        ->assertSee('Follow-up reminder')
        ->assertDontSee(':profile')
        ->assertDontSee(':nonMasking');
});

it('shows the join as doctor page in bangla with bangla digits', function (): void {
    $this->get('/join-as-doctor')
        ->assertOk()
        ->assertSee('lang="bn"', false)
        ->assertSee('ডাক্তার হিসেবে যোগ দিন')
        ->assertSee('৳২,০০০')
        ->assertSee('৳৫০০')
        ->assertSee('৳১,৫০০')
        ->assertSee('৳০.৫০')
        ->assertDontSee(':full');
});

it('links to the join page from the home page and the sitemap', function (): void {
    $this->get('/')->assertOk()->assertSee('href="'.url('/join-as-doctor').'"', false);

    $this->get('/sitemap-pages.xml')->assertOk()->assertSee('<loc>'.url('/join-as-doctor').'</loc>', false);
});
