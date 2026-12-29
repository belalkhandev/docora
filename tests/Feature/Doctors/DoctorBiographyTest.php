<?php

use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Doctors\Models\Doctor;
use App\Support\RichText;
use Inertia\Testing\AssertableInertia as Assert;

function biographyPayload(?string $bio, ?string $bangla = null): array
{
    return [
        'title' => 'Dr.', 'first_name' => 'Nadia', 'last_name' => 'Karim', 'specialties' => ['medicine'], 'degrees' => 'MBBS', 'bio' => $bio,
        'years_of_experience' => 5, 'languages' => ['Bangla'], 'services' => [], 'education' => [], 'experience' => [], 'social' => [],
        'bn' => $bangla === null ? null : ['full_name' => 'ডা. নাদিয়া করিম', 'headline' => null, 'bio' => $bangla, 'services' => []],
    ];
}

beforeEach(function (): void {
    $this->seed(CatalogSeeder::class);
    $this->user = User::factory()->create();
    $this->doctor = Doctor::factory()->create(['user_id' => $this->user->id, 'slug' => 'dr-bio', 'headline' => null]);
});

it('keeps formatting and strips unsafe html in both languages', function (): void {
    $english = '<h2>About me</h2><p>Works in <strong>Dhaka</strong>.</p><ul><li><p>ECG</p></li></ul><script>alert(1)</script><p onclick="x()"><a href="javascript:alert(2)">bad</a></p>';
    $bangla = '<p>আমি <strong>ঢাকায়</strong> রোগী দেখি।</p><img src=x onerror=alert(3)>';

    $this->actingAs($this->user)->put('/dashboard/profile', biographyPayload($english, $bangla))->assertSessionHasNoErrors();

    $this->doctor->refresh()->load('translations');
    expect($this->doctor->bio)->toContain('<h2>About me</h2>', '<strong>Dhaka</strong>', '<li>')->not->toContain('alert', 'onclick', 'javascript:')
        ->and($this->doctor->translations->first()->bio)->toBe('<p>আমি <strong>ঢাকায়</strong> রোগী দেখি।</p>');

    $this->withUnencryptedCookie('locale', 'bn')->get('/doctors/dr-bio')->assertOk()->assertSee('<strong>ঢাকায়</strong>', false)
        ->assertSee('<meta name="description" content="আমি ঢাকায় রোগী দেখি।">', false);
});

it('keeps text color and alignment but no other inline style', function (): void {
    $this->actingAs($this->user)->put('/dashboard/profile', biographyPayload('<p style="text-align: center; position: fixed"><span style="color: #2563eb; font-size: 90px">Blue</span></p>'))->assertSessionHasNoErrors();

    expect($this->doctor->refresh()->bio)->toBe('<p style="text-align:center;"><span style="color:#2563eb;">Blue</span></p>');
});

it('shows biographies saved before the editor as safe paragraphs', function (): void {
    $this->doctor->update(['bio' => "First line\nSecond <b>line</b>\n\nBP < 140 & stable"]);
    $html = '<p>First line<br />Second &lt;b&gt;line&lt;/b&gt;</p><p>BP &lt; 140 &amp; stable</p>';

    $this->get('/doctors/dr-bio')->assertOk()->assertSee($html, false);
    $this->actingAs($this->user)->get('/dashboard/profile')->assertInertia(fn (Assert $page) => $page->where('profile.bio', $html));
    $this->getJson('/api/v1/doctors/dr-bio')->assertOk()
        ->assertJsonPath('data.bio', "First line\nSecond <b>line</b>\nBP < 140 & stable")
        ->assertJsonPath('data.bio_html', $html);
});

it('cleans unsafe markup that was stored before the editor', function (): void {
    $this->doctor->update(['bio' => '<p>Hello</p><script>alert(1)</script>']);

    $this->get('/doctors/dr-bio')->assertOk()->assertDontSee('alert(1)', false);
});

it('limits the visible text, not the markup', function (): void {
    $bold = str_repeat('<p><strong>অ</strong></p>', 500);

    $this->actingAs($this->user)->put('/dashboard/profile', biographyPayload($bold))->assertSessionHasNoErrors();
    $this->actingAs($this->user)->put('/dashboard/profile', biographyPayload('<p>'.str_repeat('a', 3001).'</p>'))->assertSessionHasErrors('bio');
    $this->actingAs($this->user)->put('/dashboard/profile', biographyPayload('<p>ok</p>', '<p>'.str_repeat('a', 3001).'</p>'))->assertSessionHasErrors('bn.bio');
});

it('treats empty markup as no biography', function (): void {
    expect(RichText::html('<p></p>'))->toBeNull()
        ->and(RichText::html(" \n "))->toBeNull()
        ->and(preg_replace('/\s+/', '', RichText::html(RichText::html("One\n\nTwo"))))->toBe('<p>One</p><p>Two</p>');
});
