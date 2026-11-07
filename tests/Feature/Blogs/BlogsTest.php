<?php

declare(strict_types=1);

use App\Modules\Auth\Models\User;
use App\Modules\Blogs\Models\BlogPost;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Doctors\Models\Doctor;
use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia as Assert;

function articlePayload(array $overrides = []): array
{
    return [
        'title' => 'Living well with high blood pressure',
        'excerpt' => 'Practical steps to keep your blood pressure under control.',
        'category' => 'Prevention',
        'content_html' => '<h2>Why it matters</h2><p>Hypertension is common and manageable with <strong>consistent care</strong>. <script>alert(1)</script></p>',
        'status' => 'published',
        ...$overrides,
    ];
}

beforeEach(function (): void {
    $this->seed(CatalogSeeder::class);
    $this->user = User::factory()->create();
    $this->doctor = Doctor::factory()->create(['user_id' => $this->user->id, 'slug' => 'dr-writer']);
});

it('creates sanitized articles with unique slugs and publishing dates', function (): void {
    $this->actingAs($this->user)->post('/dashboard/blogs', articlePayload())->assertRedirect(route('dashboard.blogs.index'));
    $this->actingAs($this->user)->post('/dashboard/blogs', articlePayload(['status' => 'draft']))->assertSessionHasNoErrors();

    $posts = BlogPost::query()->orderBy('id')->get();

    expect($posts[0]->slug)->toBe('living-well-with-high-blood-pressure')
        ->and($posts[1]->slug)->toBe('living-well-with-high-blood-pressure-2')
        ->and($posts[0]->content_html)->not->toContain('<script')->toContain('<strong>consistent care</strong>')
        ->and($posts[0]->published_at)->not->toBeNull()
        ->and($posts[1]->published_at)->toBeNull()
        ->and($posts[0]->read_minutes)->toBeGreaterThanOrEqual(1);

    $this->actingAs($this->user)->post('/dashboard/blogs', ['title' => ''])->assertSessionHasErrors(['title', 'excerpt', 'content_html']);
});

it('serves public listing and article pages with article structured data', function (): void {
    $this->actingAs($this->user)->post('/dashboard/blogs', articlePayload());
    $this->actingAs($this->user)->post('/dashboard/blogs', articlePayload(['title' => 'Hidden draft', 'status' => 'draft']));
    auth()->logout();

    $this->get('/doctors/dr-writer/blogs')->assertOk()->assertSee('Living well with high blood pressure')->assertDontSee('Hidden draft');

    $this->get('/doctors/dr-writer/blogs/living-well-with-high-blood-pressure')
        ->assertOk()
        ->assertSee('"@type":"Article"', false)
        ->assertSee('"@type":"BreadcrumbList"', false)
        ->assertSee('Why it matters')
        ->assertDontSee('alert(1)', false);

    $this->get('/doctors/dr-writer/blogs/hidden-draft')->assertNotFound();
    $this->get('/doctors/dr-writer')->assertSee('Living well with high blood pressure');
});

it('lists published articles from all doctors on the site blog and in the header menu', function (): void {
    $this->actingAs($this->user)->post('/dashboard/blogs', articlePayload());
    $this->actingAs($this->user)->post('/dashboard/blogs', articlePayload(['title' => 'Hidden draft', 'status' => 'draft']));
    auth()->logout();

    $this->withUnencryptedCookie('locale', 'en')->get('/blog')
        ->assertOk()
        ->assertSee('Living well with high blood pressure')
        ->assertDontSee('Hidden draft')
        ->assertSee('href="'.route('blog.index').'"', false)
        ->assertSee('href="'.route('specialties.show', 'cardiology').'"', false)
        ->assertDontSee('For doctors');
});

it('edits and deletes only the owners articles', function (): void {
    $this->actingAs($this->user)->post('/dashboard/blogs', articlePayload());
    $post = BlogPost::query()->firstOrFail();

    $this->actingAs($this->user)->get("/dashboard/blogs/{$post->id}/edit")->assertInertia(fn (Assert $page) => $page
        ->component('Dashboard/Blogs/Form')->where('post.title', $post->title));

    $this->actingAs($this->user)->put("/dashboard/blogs/{$post->id}", articlePayload(['title' => 'Renamed', 'status' => 'draft']))->assertSessionHasNoErrors();
    expect($post->refresh()->title)->toBe('Renamed')->and($post->slug)->toBe('living-well-with-high-blood-pressure');

    $intruder = User::factory()->create();
    Doctor::factory()->create(['user_id' => $intruder->id]);
    $this->actingAs($intruder)->put("/dashboard/blogs/{$post->id}", articlePayload())->assertNotFound();
    $this->actingAs($intruder)->delete("/dashboard/blogs/{$post->id}")->assertNotFound();

    $this->actingAs($this->user)->delete("/dashboard/blogs/{$post->id}")->assertRedirect();
    expect(BlogPost::query()->count())->toBe(0);
});

it('exposes articles on the api and in the sitemap', function (): void {
    Cache::flush();
    $this->actingAs($this->user, 'sanctum');

    $created = $this->postJson('/api/v1/doctor/blogs', articlePayload())->assertCreated()->json('data');
    $this->getJson('/api/v1/doctor/blogs')->assertJsonPath('meta.total', 1);
    $this->putJson("/api/v1/doctor/blogs/{$created['id']}", articlePayload(['title' => 'Updated title']))->assertOk()->assertJsonPath('data.title', 'Updated title');

    $this->getJson('/api/v1/doctors/dr-writer/blogs')->assertOk()->assertJsonPath('data.0.slug', $created['slug']);
    $this->getJson("/api/v1/doctors/dr-writer/blogs/{$created['slug']}")->assertOk()->assertJsonStructure(['data' => ['content_html']]);
    $this->getJson('/api/v1/doctors/dr-writer/blogs/nope')->assertNotFound();

    $this->get('/sitemap-articles.xml')->assertOk()->assertSee('/doctors/dr-writer/blogs/'.$created['slug'], false);

    $this->deleteJson("/api/v1/doctor/blogs/{$created['id']}")->assertNoContent();
});
