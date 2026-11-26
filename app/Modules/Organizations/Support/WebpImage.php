<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Stores an uploaded photo on the public disk as WebP, scaled down to fit within $max pixels.
 */
final class WebpImage
{
    public static function store(UploadedFile $file, string $directory, int $max = 1600): string
    {
        $source = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));

        if ($source === false) {
            throw ValidationException::withMessages(['image' => 'This file could not be read as an image.']);
        }

        $width = imagesx($source);
        $height = imagesy($source);
        $scale = min(1, $max / max($width, $height));
        $image = $source;

        if ($scale < 1) {
            $image = imagecreatetruecolor((int) round($width * $scale), (int) round($height * $scale));
            imagealphablending($image, false);
            imagesavealpha($image, true);
            imagecopyresampled($image, $source, 0, 0, 0, 0, imagesx($image), imagesy($image), $width, $height);
        }

        ob_start();
        imagewebp($image, null, 82);
        $bytes = (string) ob_get_clean();

        $path = trim($directory, '/').'/'.Str::random(32).'.webp';
        Storage::disk('public')->put($path, $bytes, 'public');

        return $path;
    }

    public static function delete(?string $path): void
    {
        if ($path !== null && $path !== '') {
            Storage::disk('public')->delete($path);
        }
    }

    public static function url(?string $path): ?string
    {
        return $path ? Storage::disk('public')->url($path) : null;
    }
}
