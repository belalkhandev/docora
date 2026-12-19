<?php

declare(strict_types=1);

use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Catalog\Models\Area;
use App\Modules\Catalog\Models\City;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Hospitals\Models\Hospital;
use App\Modules\Organizations\Enums\MembershipStatus;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationDoctor;
use App\Modules\Organizations\Models\OrganizationPage;
use App\Modules\Prescriptions\Models\Drug;
use App\Modules\Sms\Models\SmsLog;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    Cache::flush();
    $this->seed(CatalogSeeder::class);
    $this->owner = User::factory()->role(UserRole::Organization)->create(['phone' => '01811000000']);
    $this->organization = Organization::factory()->withOwner($this->owner)->create(['name' => 'Green Life Clinic', 'type' => 'clinic', 'slug' => 'green-life', 'phone' => '029990000']);
});

function pagePayload(array $overrides = []): array
{
    return [
        'tagline' => 'Family care in Dhanmondi',
        'tagline_bn' => 'ধানমন্ডিতে পারিবারিক চিকিৎসা',
        'about' => 'A 50 bed clinic with day surgery.',
        'services' => [['name' => 'Day surgery', 'description' => 'Same-day procedures', 'price' => '5000']],
        'locations' => [['name' => 'Main', 'address' => 'Road 7, Dhanmondi', 'area' => 'Dhanmondi', 'phone' => '01700000000']],
        'faqs' => [['question' => 'Do you take walk-ins?', 'answer' => 'Yes, every day.']],
        'sections' => ['about', 'services', 'doctors', 'locations', 'faqs', 'contact'],
        ...$overrides,
    ];
}

function pageDoctor(Organization $organization, bool $listed = true): Doctor
{
    $doctor = Doctor::factory()->create(['user_id' => User::factory()->create()->id, 'first_name' => 'Nadia', 'last_name' => fake()->unique()->lastName(), 'accepts_appointments' => true]);
    Chamber::factory()->create(['doctor_id' => $doctor->id]);
    OrganizationDoctor::query()->create(['organization_id' => $organization->id, 'doctor_id' => $doctor->id, 'status' => MembershipStatus::Active, 'show_on_org_page' => $listed, 'joined_at' => now()]);

    return $doctor;
}

/** @return list<array<string, mixed>> */
function jsonLd(string $html): array
{
    preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $matches);

    return array_map(fn (string $json): array => json_decode($json, true, flags: JSON_THROW_ON_ERROR), $matches[1]);
}

it('lets a verified clinic publish a page that shows its member doctors with Book buttons', function (): void {
    $listed = pageDoctor($this->organization);
    $hidden = pageDoctor($this->organization, listed: false);

    $this->actingAs($this->owner)->put('/org/page', pagePayload())->assertSessionHasNoErrors();
    $this->actingAs($this->owner)->patch('/org/page/publish', ['publish' => true])->assertSessionHasNoErrors();
    auth()->logout();

    $html = $this->withUnencryptedCookie('locale', 'en')->get('/organizations/green-life')
        ->assertOk()
        ->assertSee('Green Life Clinic')
        ->assertSee('Family care in Dhanmondi')
        ->assertSee('Day surgery')
        ->assertSee($listed->last_name)
        ->assertDontSee($hidden->last_name)
        ->assertSee(locale_route('doctors.book', ['doctor' => $listed->slug]), false)
        ->assertSee('<link rel="canonical" href="'.url('/organizations/green-life').'">', false)
        ->assertSee('index, follow', false)
        ->assertDontSee('hreflang=', false)
        ->getContent();

    $schemas = collect(jsonLd($html));
    $clinic = $schemas->firstWhere('@type', 'MedicalClinic');
    expect($clinic['name'])->toBe('Green Life Clinic')
        ->and($clinic['member'][0]['@type'])->toBe('Physician')
        ->and($schemas->firstWhere('@type', 'FAQPage')['mainEntity'][0]['name'])->toBe('Do you take walk-ins?');

    // Bangla visitors get the Bangla tagline.
    $this->withUnencryptedCookie('locale', 'bn')->get('/organizations/green-life')->assertOk()->assertSee('ধানমন্ডিতে পারিবারিক চিকিৎসা');

    $this->withUnencryptedCookie('locale', 'en')->get('/organizations')->assertOk()->assertSee('Green Life Clinic');
    $this->get('/sitemap-organizations.xml')->assertOk()->assertSee('<loc>'.url('/organizations/green-life').'</loc>', false);

    // The doctor's own page links back.
    $this->withUnencryptedCookie('locale', 'en')->get("/doctors/{$listed->slug}")->assertOk()->assertSee('Works with')->assertSee(url('/organizations/green-life'), false);
});

it('does not let an unverified or incomplete organization publish', function (): void {
    $this->actingAs($this->owner)->put('/org/page', pagePayload(['about' => '']))->assertSessionHasNoErrors();
    $this->actingAs($this->owner)->patch('/org/page/publish', ['publish' => true])->assertSessionHasErrors('page');

    $this->organization->update(['status' => 'pending', 'verified_at' => null]);
    $this->actingAs($this->owner)->put('/org/page', pagePayload());
    $this->actingAs($this->owner)->patch('/org/page/publish', ['publish' => true])->assertSessionHasErrors('page');
    $this->actingAs($this->owner)->get('/org/page')->assertInertia(fn (Assert $page) => $page->component('Org/Page/Edit')->where('gaps.0', 'Docora has to verify your organization first.'));

    expect(OrganizationPage::query()->sole()->is_published)->toBeFalse();
    auth()->logout();
    $this->get('/organizations/green-life')->assertNotFound();
});

it('shows staff a noindex preview of a draft, and 404 to everyone else', function (): void {
    $this->actingAs($this->owner)->put('/org/page', pagePayload());

    $this->actingAs($this->owner)->withUnencryptedCookie('locale', 'en')->get('/organizations/green-life?preview=1')->assertOk()->assertSee('not public yet')->assertSee('noindex, nofollow', false);

    $stranger = User::factory()->role(UserRole::Organization)->create();
    Organization::factory()->withOwner($stranger)->create();
    $this->actingAs($stranger)->get('/organizations/green-life?preview=1')->assertNotFound();

    auth()->logout();
    $this->get('/organizations/green-life?preview=1')->assertNotFound();
});

it('never shows brand medicines, services or prices on a pharma page', function (): void {
    $this->organization->update(['type' => 'pharma', 'name' => 'Acme Pharma']);
    Drug::query()->create(['brand' => 'Acmezole', 'generic' => 'Omeprazole', 'form' => 'Cap.', 'strength' => '20 mg', 'classes' => [], 'organization_id' => $this->organization->id]);

    $this->actingAs($this->owner)->put('/org/page', pagePayload([
        'services' => [['name' => 'Acmezole 20 mg', 'price' => '7']],
        'tests' => [['name' => 'Acmezole test', 'price' => '9']],
        'sections' => ['about', 'services', 'tests', 'locations'],
    ]))->assertSessionHasNoErrors();
    $this->actingAs($this->owner)->patch('/org/page/publish', ['publish' => true])->assertSessionHasNoErrors();

    $page = OrganizationPage::query()->sole();
    expect($page->services)->toBe([])->and($page->tests)->toBe([])->and($page->sections)->toBe(['about', 'locations']);

    // Even a section list written straight to the database is filtered by type.
    $page->update(['sections' => ['about', 'services', 'tests', 'locations'], 'services' => [['name' => 'Acmezole 20 mg', 'price' => '7', 'description' => '', 'name_bn' => '']]]);
    Cache::flush();
    auth()->logout();

    $this->get('/organizations/green-life')->assertOk()->assertSee('Acme Pharma')->assertDontSee('Acmezole');
    $this->actingAs($this->owner)->get('/org/page')->assertInertia(fn (Assert $page) => $page->where('isPharma', true)->where('sections', fn ($sections) => ! collect($sections)->pluck('key')->contains('services')));
});

it('redirects a page linked to a public hospital and shows its content there', function (): void {
    $hospital = Hospital::query()->create([
        'slug' => 'green-life-hospital', 'name' => 'Green Life Hospital', 'ownership' => 'Private', 'address' => 'Road 7',
        'area_id' => Area::query()->value('id'), 'city_id' => City::query()->value('id'), 'phone' => '029990000', 'about' => 'Hospital listing.', 'departments' => [],
    ]);
    $doctor = pageDoctor($this->organization);
    $this->actingAs($this->owner)->put('/org/page', pagePayload());
    $this->actingAs($this->owner)->patch('/org/page/publish', ['publish' => true]);

    $admin = User::factory()->role(UserRole::Admin)->create();
    $this->actingAs($admin)->patch("/admin/organizations/{$this->organization->id}/hospital", ['hospital' => 'green-life-hospital'])->assertSessionHasNoErrors();
    auth()->logout();

    $this->get('/organizations/green-life')->assertStatus(301)->assertRedirect(url('/hospitals/green-life-hospital'));
    $this->withUnencryptedCookie('locale', 'en')->get('/hospitals/green-life-hospital')->assertOk()->assertSee('Day surgery')->assertSee($doctor->last_name)->assertSee('Verified by Docora');
    $this->get('/sitemap-organizations.xml')->assertOk()->assertDontSee('/organizations/green-life<', false);
});

it('lets the platform take a page down with a reason sent to the owner', function (): void {
    $this->actingAs($this->owner)->put('/org/page', pagePayload());
    $this->actingAs($this->owner)->patch('/org/page/publish', ['publish' => true]);
    $this->get('/organizations/green-life')->assertOk();

    $admin = User::factory()->role(UserRole::Admin)->create();
    $this->actingAs($admin)->patch("/admin/organizations/{$this->organization->id}/unpublish", ['reason' => 'The cover photo shows a patient.'])->assertSessionHasNoErrors();

    expect(OrganizationPage::query()->sole()->unpublished_reason)->toBe('The cover photo shows a patient.')
        ->and(SmsLog::query()->where('recipient', '01811000000')->latest('id')->value('body'))->toContain('The cover photo shows a patient.');
    auth()->logout();
    $this->get('/organizations/green-life')->assertNotFound();
});

it('drops a doctor from the page at once when they leave', function (): void {
    $doctor = pageDoctor($this->organization);
    $this->actingAs($this->owner)->put('/org/page', pagePayload());
    $this->actingAs($this->owner)->patch('/org/page/publish', ['publish' => true]);
    auth()->logout();
    $this->get('/organizations/green-life')->assertSee($doctor->last_name);

    $this->actingAs($doctor->user)->delete("/dashboard/organizations/{$this->organization->id}")->assertRedirect();
    auth()->logout();

    $this->get('/organizations/green-life')->assertDontSee($doctor->last_name);
});

it('stores page photos as resized WebP and caps the gallery', function (): void {
    Storage::fake('public');

    $this->actingAs($this->owner)->post('/org/page/images/cover', ['image' => UploadedFile::fake()->image('cover.jpg', 3000, 1500)])->assertSessionHasNoErrors();
    $path = OrganizationPage::query()->sole()->cover_path;
    expect($path)->toEndWith('.webp');
    [$width] = getimagesizefromstring(Storage::disk('public')->get($path));
    expect($width)->toBe(2000);

    OrganizationPage::query()->update(['gallery' => array_fill(0, OrganizationPage::MAX_GALLERY, 'x.webp')]);
    $this->actingAs($this->owner)->post('/org/page/images/gallery', ['image' => UploadedFile::fake()->image('g.jpg')])->assertSessionHasErrors('image');
});

it('keeps the editor to page editors', function (): void {
    $viewer = User::factory()->role(UserRole::Organization)->create();
    $this->organization->members()->create(['user_id' => $viewer->id, 'role' => 'viewer']);
    $this->actingAs($viewer)->get('/org/page')->assertForbidden();
    $this->actingAs($viewer)->put('/org/page', pagePayload())->assertForbidden();
});

it('formats the about text and strips unsafe html', function (): void {
    $about = '<h2>Who we are</h2><p>Open <strong>24 hours</strong>.</p><script>alert(1)</script>';
    $this->actingAs($this->owner)->put('/org/page', pagePayload(['about' => $about, 'about_bn' => '<p>সবসময় <em>খোলা</em></p>']))->assertSessionHasNoErrors();

    $page = OrganizationPage::query()->sole();
    expect($page->about)->toContain('<h2>Who we are</h2>', '<strong>24 hours</strong>')->not->toContain('alert')
        ->and($page->about_bn)->toBe('<p>সবসময় <em>খোলা</em></p>');

    $this->actingAs($this->owner)->withUnencryptedCookie('locale', 'en')->get('/organizations/green-life?preview=1')->assertOk()
        ->assertSee('<strong>24 hours</strong>', false)->assertDontSee('alert(1)', false);

    $page->update(['about' => "Old <b>text</b>\n\nSecond"]);
    $this->actingAs($this->owner)->get('/org/page')->assertInertia(fn (Assert $inertia) => $inertia
        ->where('page.about', '<p>Old &lt;b&gt;text&lt;/b&gt;</p><p>Second</p>'));

    $this->actingAs($this->owner)->put('/org/page', pagePayload(['about' => '<p>'.str_repeat('a', 5001).'</p>']))->assertSessionHasErrors('about');
});
