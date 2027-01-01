<?php

namespace App\Modules\Site\Http\Controllers;

use App\Support\WebpImage;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

/**
 * Pictures of public pages that are at R2. The web server answers by itself for those still in its own folder.
 */
final class PublicFileController
{
    public function show(string $path): Response
    {
        $bytes = Storage::disk('public')->get($path);
        abort_if($bytes === null, 404);

        return $this->picture($bytes, match (pathinfo($path, PATHINFO_EXTENSION)) {
            'webp' => 'image/webp',
            'png' => 'image/png',
            default => 'image/jpeg',
        });
    }

    public function thumbnail(string $width, string $path): Response
    {
        $file = "w{$width}/{$path}";
        $bytes = Storage::disk('thumbs')->get($file);

        if ($bytes === null) {
            $original = Storage::disk('public')->get($path);
            $bytes = $original === null ? null : WebpImage::thumbnail($original, (int) $width);
            abort_if($bytes === null, 404);
            Storage::disk('thumbs')->put($file, $bytes);
        }

        return $this->picture($bytes, 'image/webp');
    }

    private function picture(string $bytes, string $type): Response
    {
        // A new picture always gets a new name, so a browser may keep this one.
        return response($bytes, 200, ['Content-Type' => $type, 'Cache-Control' => 'public, max-age=31536000, immutable']);
    }
}
