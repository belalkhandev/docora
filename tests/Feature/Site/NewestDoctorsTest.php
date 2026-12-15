<?php

declare(strict_types=1);

use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Doctors\Data\DoctorSummaryData;
use App\Modules\Doctors\Enums\DoctorStatus;
use App\Modules\Doctors\Models\Doctor;

beforeEach(function (): void {
    $this->seed(CatalogSeeder::class);
});

it('passes the eight newest published doctors to the home page, newest first', function (): void {
    $now = now()->startOfMinute();

    foreach ([5, 1, 9, 3, 7, 2, 8, 4, 6, 10] as $days) {
        Doctor::factory()->create(['slug' => "dr-{$days}-days", 'published_at' => $now->copy()->subDays($days)]);
    }

    Doctor::factory()->create(['slug' => 'dr-1-days-later', 'published_at' => $now->copy()->subDays(1)]);
    Doctor::factory()->status(DoctorStatus::Draft)->create(['slug' => 'dr-draft', 'published_at' => $now]);
    Doctor::factory()->status(DoctorStatus::Pending)->create(['slug' => 'dr-pending', 'published_at' => $now->copy()->addDay()]);
    Doctor::factory()->status(DoctorStatus::Suspended)->create(['slug' => 'dr-suspended', 'published_at' => $now->copy()->addDays(2)]);

    $newest = $this->get('/')->assertOk()->viewData('newest');
    $slugs = collect($newest)->pluck('slug')->all();
    $published = Doctor::query()->whereIn('slug', $slugs)->pluck('published_at', 'slug');
    $timestamps = collect($slugs)->map(fn (string $slug): int => $published[$slug]->getTimestamp());

    expect($newest)->toHaveCount(8)->each->toBeInstanceOf(DoctorSummaryData::class);
    expect($slugs)->toBe(['dr-1-days-later', 'dr-1-days', 'dr-2-days', 'dr-3-days', 'dr-4-days', 'dr-5-days', 'dr-6-days', 'dr-7-days']);
    expect($timestamps->all())->toBe($timestamps->sortDesc()->values()->all());
    expect(array_intersect($slugs, ['dr-draft', 'dr-pending', 'dr-suspended']))->toBeEmpty();
});

it('renders the newest doctors as a card deck with numbered dots', function (): void {
    Doctor::factory()->create(['first_name' => 'Nadia', 'last_name' => 'Islam', 'profile_photo_url' => null, 'published_at' => now()]);
    Doctor::factory()->create(['first_name' => 'Karim', 'last_name' => 'Uddin', 'published_at' => now()->subDay()]);

    $this->withUnencryptedCookie('locale', 'en')->get('/')
        ->assertOk()
        ->assertSee('doctorDeck({ count: 2 })', false)
        ->assertSee('aria-roledescription="carousel"', false)
        ->assertSee('aria-label="Newly joined doctors"', false)
        ->assertSeeInOrder(['Nadia Islam', 'Karim Uddin'])
        ->assertDontSee('Next doctor')
        ->assertSee('>NI</span>', false)
        ->assertDontSee('BMDC registration checked');

    $this->withUnencryptedCookie('locale', 'bn')->get('/')->assertOk()->assertSee('নতুন যুক্ত হওয়া ডাক্তার');
});

it('shows a single static card when only one doctor is published', function (): void {
    Doctor::factory()->create(['first_name' => 'Nadia', 'last_name' => 'Islam']);
    Doctor::factory()->status(DoctorStatus::Draft)->create();

    $this->withUnencryptedCookie('locale', 'en')->get('/')
        ->assertOk()
        ->assertSee('Nadia Islam')
        ->assertDontSee('doctorDeck(', false)
        ->assertDontSee('aria-roledescription="carousel"', false);
});

it('leaves the deck out when no doctor is published', function (): void {
    expect($this->get('/')->assertOk()->assertDontSee('doctorDeck(', false)->viewData('newest'))->toBe([]);
});
