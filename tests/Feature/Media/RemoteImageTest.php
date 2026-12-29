<?php

use App\Modules\Media\Services\RemoteImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;

function photoBytes(): string
{
    $file = UploadedFile::fake()->image('doctor.jpg', 30, 40);

    return (string) file_get_contents($file->getRealPath());
}

it('hands over the downloaded picture and then removes the temporary file', function (): void {
    Http::preventStrayRequests();
    Http::fake(['photos.test/*' => Http::response(photoBytes())]);

    [$path, $size, $mime] = app(RemoteImage::class)->download('https://photos.test/a.jpg', ['photos.test'],
        fn (UploadedFile $file): array => [$file->getRealPath(), getimagesize($file->getRealPath()), $file->getMimeType()]);

    expect([$size[0], $size[1], $mime])->toBe([30, 40, 'image/jpeg'])
        ->and(is_file($path))->toBeFalse();
});

it('never opens a link that is not https on an allowed host', function (string $url): void {
    Http::preventStrayRequests();
    Http::fake(['*' => Http::response(photoBytes())]);

    expect(fn () => app(RemoteImage::class)->download($url, ['photos.test'], fn (): bool => true))
        ->toThrow(RuntimeException::class, 'may not be taken');

    Http::assertNothingSent();
})->with([
    'http://photos.test/a.jpg',
    'https://127.0.0.1/a.jpg',
    'https://photos.test.evil.test/a.jpg',
    'https://photos.test@evil.test/a.jpg',
    'https://someone@photos.test/a.jpg',
    'https://photos.test:8443/a.jpg',
    'file:///etc/passwd',
    'not a link',
]);

it('stops when the answer is not a usable picture', function (Closure $answer, string $message): void {
    Http::preventStrayRequests();
    Http::fake(['photos.test/*' => $answer()]);
    $used = false;

    expect(function () use (&$used): void {
        app(RemoteImage::class)->download('https://photos.test/a.jpg', ['photos.test'], function () use (&$used): void {
            $used = true;
        });
    })->toThrow(RuntimeException::class, $message);

    expect($used)->toBeFalse();
})->with([
    'missing' => [fn () => Http::response('gone', 404), '404'],
    'redirect' => [fn () => Http::response('', 302, ['Location' => 'https://127.0.0.1/']), '302'],
    'web page' => [fn () => Http::response('<html></html>'), 'does not give a picture'],
    'too large' => [fn () => Http::response(photoBytes().str_repeat('0', 5 * 1024 * 1024)), 'too large'],
    'no connection' => [fn () => Http::failedConnection(), 'could not be downloaded'],
]);
