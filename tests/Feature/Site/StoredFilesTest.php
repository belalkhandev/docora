<?php

use App\Modules\Auth\Models\User;
use App\Modules\Doctors\Models\Doctor;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** The settings with FILES_ON_R2 turned on or off. */
function fileSettings(bool $onR2): array
{
    // Laravel reads both, and which one has the value depends on the .env file.
    [$server, $env] = [$_SERVER, $_ENV];
    $_SERVER['FILES_ON_R2'] = $_ENV['FILES_ON_R2'] = $onR2 ? 'true' : 'false';

    try {
        return require config_path('filesystems.php');
    } finally {
        [$_SERVER, $_ENV] = [$server, $env];
    }
}

it('shows a public picture without a cookie and lets browsers keep it', function (): void {
    Storage::fake('public');
    Storage::disk('public')->put('organizations/4/gallery/abc.webp', 'picture');

    $answer = $this->get('/storage/organizations/4/gallery/abc.webp')->assertOk()
        ->assertHeader('Content-Type', 'image/webp')
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    expect($answer->getContent())->toBe('picture')
        ->and($answer->headers->getCookies())->toBe([])
        ->and($answer->headers->get('Cache-Control'))->toContain('public')->toContain('immutable');
});

it('gives nothing else from storage', function (string $path): void {
    Storage::fake('public');
    Storage::fake('local');
    Storage::disk('local')->put('lab/1/report.pdf', 'secret');
    Storage::disk('local')->put('signatures/sign.webp', 'secret');

    $this->get("/storage/{$path}")->assertNotFound();
})->with(['doctors/missing.webp', 'lab/1/report.pdf', 'private/lab/1/report.pdf', 'signatures/sign.webp', 'doctors/../signatures/sign.webp', 'doctors/page.html']);

it('keeps every file in one closed bucket when R2 is on, with the same public addresses', function (): void {
    config(['app.url' => 'https://docora.test']);
    [$server, $r2] = [fileSettings(false)['disks'], fileSettings(true)['disks']];

    expect($server['local']['driver'])->toBe('local')
        ->and($server['public']['driver'])->toBe('local')
        ->and($r2['local'])->toMatchArray(['driver' => 's3', 'root' => 'private'])
        ->and($r2['public'])->toMatchArray(['driver' => 's3', 'root' => 'storage']);

    $url = fn (array $disk): string => Storage::build([...$disk, 'bucket' => 'docora', 'key' => 'k', 'secret' => 's', 'endpoint' => 'https://r2.test'])->url('doctors/a.webp');
    expect($url($r2['public']))->toBe($url($server['public']))->toEndWith('/storage/doctors/a.webp');
});

it('says so when a photo could not be saved, and keeps the old one', function (): void {
    $user = User::factory()->create();
    $doctor = Doctor::factory()->create(['user_id' => $user->id, 'profile_photo_url' => 'https://docora.test/storage/doctors/old.webp']);
    Storage::shouldReceive('disk')->with('public')->andReturn($disk = Mockery::mock());
    $disk->shouldReceive('putFileAs')->andReturn(false);
    $disk->shouldNotReceive('delete');

    $this->actingAs($user)->post('/dashboard/profile/photo', ['photo' => UploadedFile::fake()->image('me.jpg')])->assertSessionHasErrors('photo');

    expect($doctor->refresh()->profile_photo_url)->toEndWith('old.webp');
});

it('copies the files of this server to R2 once and leaves them here', function (): void {
    $r2 = Storage::fake('r2');
    $name = 'test-'.Str::random(12).'.txt';
    [$private, $public] = [storage_path("app/private/{$name}"), storage_path("app/public/{$name}")];
    file_put_contents($private, 'report');
    file_put_contents($public, 'photo');

    try {
        $this->artisan('files:to-r2')->assertSuccessful();
        expect($r2->get("private/{$name}"))->toBe('report')
            ->and($r2->get("storage/{$name}"))->toBe('photo')
            ->and($r2->allFiles('check'))->toBe([])
            ->and(is_file($private))->toBeTrue();
        $this->artisan('files:to-r2')->expectsOutputToContain('Copied 0')->assertSuccessful();
    } finally {
        @unlink($private);
        @unlink($public);
    }
});
