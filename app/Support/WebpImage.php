<?php

namespace App\Support;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Stores an uploaded photo as WebP, on the public disk unless another is named, scaled down to fit within $max pixels.
 */
final class WebpImage
{
    public static function store(UploadedFile $file, string $directory, int $max = 1600, string $disk = 'public'): string
    {
        $source = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));

        if ($source === false) {
            throw ValidationException::withMessages(['image' => 'This file could not be read as an image.']);
        }

        imagepalettetotruecolor($source);
        imagealphablending($source, false);
        imagesavealpha($source, true);
        $source = self::upright($source, $file);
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

        if (! Storage::disk($disk)->put($path, $bytes, $disk === 'public' ? 'public' : 'private')) {
            throw ValidationException::withMessages(['image' => 'The picture could not be saved. Please try again.']);
        }

        return $path;
    }

    private static function upright(GdImage $image, UploadedFile $file): GdImage
    {
        $orientation = $file->getMimeType() === 'image/jpeg' && function_exists('exif_read_data')
            ? (@exif_read_data($file->getRealPath())['Orientation'] ?? 1)
            : 1;
        $angle = [3 => 180, 6 => -90, 8 => 90][$orientation] ?? 0;

        return $angle === 0 ? $image : (imagerotate($image, $angle, 0) ?: $image);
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
