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
    public const array WIDTHS = [128, 256, 512, 768];

    /** Only what the app puts there, so other addresses never reach R2. */
    public const string PATH = '(?:doctors|articles|organizations)/[A-Za-z0-9/]+\.(?:webp|png|jpg|jpeg)';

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
        $bytes = self::encode(self::scaled($source, $max / max(imagesx($source), imagesy($source))), 82);

        $path = trim($directory, '/').'/'.Str::random(32).'.webp';

        if (! Storage::disk($disk)->put($path, $bytes, $disk === 'public' ? 'public' : 'private')) {
            throw ValidationException::withMessages(['image' => 'The picture could not be saved. Please try again.']);
        }

        return $path;
    }

    private static function scaled(GdImage $source, float $scale): GdImage
    {
        if ($scale >= 1) {
            return $source;
        }

        [$width, $height] = [imagesx($source), imagesy($source)];
        $image = imagecreatetruecolor(max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale)));
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagecopyresampled($image, $source, 0, 0, 0, 0, imagesx($image), imagesy($image), $width, $height);

        return $image;
    }

    private static function encode(GdImage $image, int $quality): string
    {
        ob_start();
        imagewebp($image, null, $quality);

        return (string) ob_get_clean();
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
            Storage::disk('thumbs')->delete(array_map(fn (int $width): string => "w{$width}/{$path}", self::WIDTHS));
        }
    }

    public static function thumbnail(string $bytes, int $width): ?string
    {
        $source = @imagecreatefromstring($bytes);

        if ($source === false) {
            return null;
        }

        imagepalettetotruecolor($source);
        imagealphablending($source, false);
        imagesavealpha($source, true);

        return self::encode(self::scaled($source, $width / imagesx($source)), 75);
    }

    public static function srcset(?string $url): ?string
    {
        if (preg_match('~/storage/'.self::PATH.'$~', (string) $url) !== 1) {
            return null;
        }

        return collect(self::WIDTHS)
            ->map(fn (int $width): string => str_replace('/storage/', "/storage/w{$width}/", $url)." {$width}w")
            ->implode(', ');
    }

    public static function url(?string $path): ?string
    {
        return $path ? Storage::disk('public')->url($path) : null;
    }
}
