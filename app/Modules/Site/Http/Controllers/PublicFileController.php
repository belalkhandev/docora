<?php

namespace App\Modules\Site\Http\Controllers;

use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

/**
 * Pictures of public pages that are at R2. The web server answers by itself for those still in its own folder.
 */
final class PublicFileController
{
    /** Only what the app puts there, so other addresses never reach R2. */
    public const string PATH = '(?:doctors|articles|organizations)/[A-Za-z0-9/]+\.(?:webp|png|jpg|jpeg)';

    public function __invoke(string $path): Response
    {
        $bytes = Storage::disk('public')->get($path);
        abort_if($bytes === null, 404);

        // A new picture always gets a new name, so a browser may keep this one.
        return response($bytes, 200, [
            'Content-Type' => match (pathinfo($path, PATHINFO_EXTENSION)) {
                'webp' => 'image/webp',
                'png' => 'image/png',
                default => 'image/jpeg',
            },
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }
}
