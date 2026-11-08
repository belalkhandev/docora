<?php

declare(strict_types=1);

use App\Modules\Catalog\Actions\RefreshCatalogCountsAction;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Catalog\Models\Area;
use App\Modules\Catalog\Models\Specialty;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Actions\SyncDoctorIndexAction;
use App\Modules\Doctors\Enums\DoctorStatus;
use App\Modules\Doctors\Models\Doctor;
use Illuminate\Support\Facades\DB;

function makeDoctor(string $specialty, string $area, array $attributes = []): Doctor
{
    $doctor = Doctor::factory()->create([
        'specialty_id' => Specialty::query()->where('slug', $specialty)->value('id'),
        ...$attributes,
    ]);

    $areaModel = Area::query()->where('slug', $area)->first();

    Chamber::factory()->create([
        'doctor_id' => $doctor->id,
        'area_id' => $areaModel->id,
        'latitude' => $areaModel->latitude,
        'longitude' => $areaModel->longitude,
    ]);

    app(SyncDoctorIndexAction::class)->handle($doctor);

    return $doctor;
}

beforeEach(function (): void {
    $this->seed(CatalogSeeder::class);
});

it('lists only published doctors', function (): void {
    makeDoctor('cardiology', 'dhanmondi', ['first_name' => 'Visible', 'last_name' => 'Heart', 'slug' => 'dr-visible']);
    makeDoctor('cardiology', 'dhanmondi', ['first_name' => 'Hidden', 'last_name' => 'Draft', 'slug' => 'dr-hidden', 'status' => DoctorStatus::Draft]);

    $this->get('/doctors')->assertOk()->assertSee('Visible Heart')->assertDontSee('Hidden Draft');
});

it('searches by free text and filters by specialty and area', function (): void {
    makeDoctor('cardiology', 'dhanmondi', ['first_name' => 'Aminul', 'last_name' => 'Haque', 'slug' => 'dr-aminul']);
    makeDoctor('dermatology', 'gulshan', ['first_name' => 'Sadia', 'last_name' => 'Noor', 'slug' => 'dr-sadia']);

    $this->get('/doctors?q=aminul')->assertSee('Aminul Haque')->assertDontSee('Sadia Noor');
    $this->get('/doctors?q=aminul&specialty=dermatology')->assertDontSee('Aminul Haque');
    $this->get('/doctors?q=noor&area=gulshan')->assertSee('Sadia Noor');
});

it('redirects single filter searches to canonical landing pages', function (): void {
    $this->get('/doctors?specialty=cardiology')->assertRedirect(route('specialties.show', 'cardiology'))->assertStatus(301);
});

it('renders specialty, specialty-city and area landing pages with seo metadata', function (): void {
    makeDoctor('cardiology', 'dhanmondi', ['slug' => 'dr-a']);

    $this->withUnencryptedCookie('locale', 'en')->get('/specialties/cardiology')
        ->assertOk()
        ->assertSee('Cardiology doctors', false)
        ->assertSee('"@type":"BreadcrumbList"', false)
        ->assertSee('<link rel="canonical" href="'.url('/specialties/cardiology').'">', false);

    $this->withUnencryptedCookie('locale', 'en')->get('/specialties/cardiology/dhaka')->assertOk()->assertSee('Cardiology doctors in Dhaka');
    $this->withUnencryptedCookie('locale', 'en')->get('/areas/dhaka/dhanmondi')->assertOk()->assertSee('Doctors in Dhanmondi, Dhaka');
    $this->get('/specialties/unknown')->assertNotFound();
});

it('marks empty and filtered listings as noindex', function (): void {
    $this->get('/specialties/cardiology')->assertSee('noindex', false);

    makeDoctor('cardiology', 'dhanmondi', ['slug' => 'dr-a']);

    $this->get('/specialties/cardiology')->assertSee('index, follow', false);
    $this->get('/specialties/cardiology?q=a')->assertSee('noindex', false);
});

it('shows a doctor profile with physician structured data and 404s drafts', function (): void {
    makeDoctor('cardiology', 'dhanmondi', ['slug' => 'dr-profile', 'first_name' => 'Profile', 'last_name' => 'Person']);
    makeDoctor('cardiology', 'dhanmondi', ['slug' => 'dr-draft', 'status' => DoctorStatus::Draft]);

    $this->get('/doctors/dr-profile')
        ->assertOk()
        ->assertSee('"@type":"Physician"', false)
        ->assertSee('"@type":"AggregateRating"', false)
        ->assertSee('Profile Person');

    $this->get('/doctors/dr-draft')->assertNotFound();
});

it('serves the bangla directory with localized names', function (): void {
    $doctor = makeDoctor('cardiology', 'dhanmondi', ['slug' => 'dr-bn']);
    $doctor->translations()->create(['locale' => 'bn', 'full_name' => 'ডা. বাংলা নাম', 'headline' => 'শিরোনাম']);

    $this->get('/doctors')->assertOk()->assertSee('ডা. বাংলা নাম')->assertSee('হৃদরোগ');
    $this->withUnencryptedCookie('locale', 'en')->get('/doctors')->assertOk()->assertDontSee('ডা. বাংলা নাম');
});

it('keeps the listing query count constant', function (): void {
    foreach (range(1, 8) as $i) {
        makeDoctor('cardiology', 'dhanmondi', ['slug' => "dr-{$i}"]);
    }

    DB::flushQueryLog();
    DB::enableQueryLog();

    $this->get('/doctors')->assertOk();

    // One of these is the assistant widget reading its settings on a cold cache.
    expect(count(DB::getQueryLog()))->toBeLessThanOrEqual(11);
});

it('exposes the directory through the versioned api', function (): void {
    makeDoctor('cardiology', 'dhanmondi', ['slug' => 'dr-api', 'first_name' => 'Api', 'last_name' => 'Doc']);

    $this->getJson('/api/v1/doctors')
        ->assertOk()
        ->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.slug', 'dr-api')
        ->assertJsonPath('data.0.specialty.slug', 'cardiology');

    $this->getJson('/api/v1/doctors/dr-api')->assertOk()->assertJsonPath('data.chambers.0.area.slug', 'dhanmondi');
    $this->getJson('/api/v1/doctors/missing')->assertNotFound();
    $this->getJson('/api/v1/doctors?per_page=500')->assertUnprocessable();
    $this->getJson('/api/v1/specialties')->assertOk()->assertJsonStructure(['data' => [['slug', 'name', 'doctors_count']]]);
    $this->getJson('/api/v1/areas')->assertOk();
    $this->getJson('/api/v1/cities')->assertOk();
});

it('orders by distance when coordinates are supplied', function (): void {
    makeDoctor('cardiology', 'uttara', ['slug' => 'dr-far', 'rating' => 5.0]);
    makeDoctor('cardiology', 'dhanmondi', ['slug' => 'dr-near', 'rating' => 3.0]);

    $response = $this->getJson('/api/v1/doctors?near=23.7461,90.3742')->assertOk();

    expect($response->json('data.0.slug'))->toBe('dr-near')
        ->and($response->json('data.0.distance_km'))->toBeLessThan(1.0);

    $this->getJson('/api/v1/doctors?near=23.7461,90.3742&radius_km=5')->assertJsonPath('meta.total', 1);
});

it('refreshes catalog counts', function (): void {
    makeDoctor('cardiology', 'dhanmondi', ['slug' => 'dr-count']);

    app(RefreshCatalogCountsAction::class)->handle();

    expect(Specialty::query()->where('slug', 'cardiology')->value('doctors_count'))->toBe(1)
        ->and(Area::query()->where('slug', 'dhanmondi')->value('doctors_count'))->toBe(1);
});
