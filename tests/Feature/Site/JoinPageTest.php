<?php

use App\Modules\Auth\Models\User;
use App\Modules\Organizations\Services\OrgPricingService;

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
    $this->withUnencryptedCookie('locale', 'bn')->get('/join-as-doctor')
        ->assertOk()
        ->assertSee('<html lang="bn"', false)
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

it('shows organizations what they get and the seat prices an admin has set', function (): void {
    app(OrgPricingService::class)->saveTiers([
        'seat_appointments' => [['min_seats' => 1, 'price_per_seat' => 620], ['min_seats' => 20, 'price_per_seat' => 510]],
        'seat_prescriptions' => [['min_seats' => 1, 'price_per_seat' => 1130]],
        'profile_fee_cover' => [['min_seats' => 1, 'price_per_seat' => 1000]],
    ]);

    $this->withUnencryptedCookie('locale', 'en')->get('/for-organizations')->assertOk()
        ->assertSee('Run your whole organization on one platform')
        ->assertSee('৳620')->assertSee('৳510 each from 20 doctors')->assertSee('৳1,130')
        ->assertSee('from ৳620 a month each')
        ->assertDontSee(':price')->assertDontSee(':count')->assertDontSee(':appointments');

    $this->withUnencryptedCookie('locale', 'bn')->get('/for-organizations')->assertOk()
        ->assertSee('আপনার পুরো প্রতিষ্ঠান, এক প্ল্যাটফর্মে')
        ->assertSee('২০ জন ডাক্তার থেকে প্রতিটি ৳৫১০');
});

it('leads from the page for organizations to the account form of the chosen type', function (): void {
    $this->get('/for-organizations')->assertOk()
        ->assertSee('href="'.url('/register/organization').'"', false)
        ->assertSee('href="'.url('/register/organization?type=diagnostic').'"', false);

    $this->actingAs(User::factory()->create())->get('/for-organizations')->assertOk();
    $this->get('/sitemap-pages.xml')->assertOk()->assertSee('<loc>'.url('/for-organizations').'</loc>', false);
});
