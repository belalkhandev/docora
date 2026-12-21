<?php

declare(strict_types=1);

use App\Modules\Auth\Models\User;
use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Doctors\Models\Doctor;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    $this->seed(CatalogSeeder::class);
    Storage::fake('local');
    Storage::fake('public');
    $this->user = User::factory()->create();
    $this->doctor = Doctor::factory()->create(['user_id' => $this->user->id]);
});

it('keeps an uploaded signature on the private disk and replaces the old one', function (): void {
    $this->actingAs($this->user)->post('/dashboard/profile/signature', ['signature' => UploadedFile::fake()->image('sign.png', 600, 200)])->assertSessionHasNoErrors();
    $first = $this->doctor->refresh()->signature_path;

    Storage::disk('local')->assertExists($first);
    expect(Storage::disk('public')->allFiles())->toBe([]);

    $this->get('/dashboard/profile')->assertInertia(fn (Assert $page) => $page->where('signature', fn (string $uri): bool => str_starts_with($uri, 'data:image/webp;base64,')));

    $this->post('/dashboard/profile/signature', ['signature' => UploadedFile::fake()->image('new.png', 500, 200)])->assertSessionHasNoErrors();
    Storage::disk('local')->assertMissing($first)->assertExists($this->doctor->refresh()->signature_path);
});

it('removes the signature and rejects a file that is not a picture', function (): void {
    $this->actingAs($this->user)->post('/dashboard/profile/signature', ['signature' => UploadedFile::fake()->create('sign.pdf', 20, 'application/pdf')])->assertSessionHasErrors('signature');

    $this->post('/dashboard/profile/signature', ['signature' => UploadedFile::fake()->image('sign.png', 600, 200)]);
    $path = $this->doctor->refresh()->signature_path;

    $this->delete('/dashboard/profile/signature')->assertSessionHasNoErrors();

    Storage::disk('local')->assertMissing($path);
    expect($this->doctor->refresh()->signature_path)->toBeNull();
});
