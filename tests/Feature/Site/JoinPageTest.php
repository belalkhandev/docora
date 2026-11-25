<?php

declare(strict_types=1);

it('shows the join as doctor page with plan prices in english', function (): void {
    $this->withUnencryptedCookie('locale', 'en')
        ->get('/join-as-doctor')
        ->assertOk()
        ->assertSee('lang="en"', false)
        ->assertSee('Join as a doctor')
        ->assertSee('৳500')
        ->assertSee('৳1,000')
        ->assertSee('/lifetime')
        ->assertSee('/month')
        ->assertSee('Who is a premium doctor?')
        ->assertSee('Coming soon')
        ->assertDontSee('৳2,000')->assertDontSee('৳1,500')
        ->assertDontSee('SMS cost')
        ->assertDontSee(':profile')
        ->assertDontSee(':appointments')
        ->assertDontSee(':prescriptions')
        ->assertDontSee(':full');
});

it('shows the join as doctor page in bangla with bangla digits', function (): void {
    $this->get('/join-as-doctor')
        ->assertOk()
        ->assertSee('lang="bn"', false)
        ->assertSee('ডাক্তার হিসেবে যোগ দিন')
        ->assertSee('৳৫০০')
        ->assertSee('/লাইফটাইম')
        ->assertSee('/মাস')
        ->assertSee('৳১,০০০')
        ->assertSee('প্রিমিয়াম ডাক্তার')
        ->assertDontSee('৳২,০০০')->assertDontSee('৳১,৫০০')
        ->assertDontSee(':full');
});

it('renders the configured videos on the join page', function (): void {
    config(['docora.join.videos' => ['hero' => 'https://cdn.example.com/hero.mp4', 'prescription' => 'https://www.youtube.com/embed/abc123']]);

    $this->get('/join-as-doctor')
        ->assertOk()
        ->assertSee('<video src="https://cdn.example.com/hero.mp4"', false)
        ->assertSee('<iframe src="https://www.youtube.com/embed/abc123"', false);
});

it('links to the join page from the home page and the sitemap', function (): void {
    $this->get('/')->assertOk()->assertSee('href="'.url('/join-as-doctor').'"', false);

    $this->get('/sitemap-pages.xml')->assertOk()->assertSee('<loc>'.url('/join-as-doctor').'</loc>', false);
});
