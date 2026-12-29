<?php

use App\Modules\Auth\Models\User;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Media\Models\Media;
use App\Modules\Media\Services\MediaService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

function hugePng(): UploadedFile
{
    $header = 'IHDR'.pack('NNCCCCC', 20000, 20000, 8, 2, 0, 0, 0);

    return UploadedFile::fake()->createWithContent('huge.png', "\x89PNG\r\n\x1a\n".pack('N', 13).$header.pack('N', crc32($header)));
}

it('saves a picture as a small webp that belongs to its owner', function (): void {
    Storage::fake('public');
    $doctor = Doctor::factory()->create();

    $media = app(MediaService::class)->upload(UploadedFile::fake()->image('big.jpg', 2000, 1000), $doctor, 'photo', 'doctors', 800);

    [$width, $height, $type] = getimagesizefromstring(Storage::disk('public')->get($media->path));
    expect([$width, $height, $type])->toBe([800, 400, IMAGETYPE_WEBP])
        ->and($media->path)->toStartWith('doctors/')
        ->and($doctor->photos()->sole()->is($media))->toBeTrue();
});

it('deletes the file together with its record', function (): void {
    Storage::fake('public');
    $service = app(MediaService::class);
    $media = $service->upload(UploadedFile::fake()->image('me.jpg'), Doctor::factory()->create(), 'photo', 'doctors');

    $service->delete($media);

    expect(Media::query()->count())->toBe(0)
        ->and(Storage::disk('public')->allFiles())->toBe([]);
});

it('leaves no file behind when the record cannot be saved', function (): void {
    Storage::fake('public');

    expect(fn () => app(MediaService::class)->upload(UploadedFile::fake()->image('me.jpg'), new Doctor, 'photo', 'doctors'))
        ->toThrow(Exception::class);

    expect(Storage::disk('public')->allFiles())->toBe([]);
});

it('refuses a file it cannot open safely', function (Closure $file, string $message): void {
    Storage::fake('public');

    expect(fn () => app(MediaService::class)->upload($file(), Doctor::factory()->create(), 'photo', 'doctors'))
        ->toThrow(ValidationException::class, $message);

    expect(Media::query()->count())->toBe(0)
        ->and(Storage::disk('public')->allFiles())->toBe([]);
})->with([
    'not a picture' => [fn () => UploadedFile::fake()->createWithContent('me.jpg', 'hello'), 'could not be read'],
    'far too many pixels' => [fn () => hugePng(), 'too large'],
]);

it('replaces the photo of a doctor and removes the old file', function (): void {
    Storage::fake('public');
    Storage::disk('public')->put('doctors/before.jpg', 'saved before the media table');
    $user = User::factory()->create();
    $doctor = Doctor::factory()->create(['user_id' => $user->id, 'profile_photo_url' => 'https://docora.test/storage/doctors/before.jpg']);
    $this->actingAs($user);

    $this->post('/dashboard/profile/photo', ['photo' => UploadedFile::fake()->image('first.jpg')])->assertSessionHasNoErrors();
    $first = $doctor->photos()->sole();
    Storage::disk('public')->assertMissing('doctors/before.jpg')->assertExists($first->path);

    $this->post('/dashboard/profile/photo', ['photo' => UploadedFile::fake()->image('second.jpg')])->assertSessionHasNoErrors();
    $second = $doctor->photos()->sole();

    expect($second->path)->not->toBe($first->path)
        ->and($doctor->refresh()->profile_photo_url)->toBe($second->url())
        ->and(Storage::disk('public')->allFiles())->toBe([$second->path]);
});
