<?php

namespace App\Modules\Desktop\Http\Controllers\Web;

use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Inertia\Inertia;
use Inertia\Response as Page;

final class OfflineController extends Controller
{
    private const string WORKER = 'src/offline/worker.ts';

    /** The page a browser shows without internet in place of one it does not keep. */
    public function page(): Page
    {
        return Inertia::render('Dashboard/Offline');
    }

    public function clinicPage(): Page
    {
        return Inertia::render('Org/Offline');
    }

    /**
     * Answers from the site's root, because a browser lets a worker look after only the pages below its own address.
     * The file name of the built worker changes with its content, which is how the browser notices a new one.
     */
    public function worker(): Response
    {
        $manifest = public_path('build/manifest.json');
        $file = is_file($manifest) ? json_decode((string) file_get_contents($manifest), true)[self::WORKER]['file'] ?? null : null;

        abort_if($file === null, 404);

        return response("import \"/build/{$file}\";\n")->withHeaders([
            'Content-Type' => 'text/javascript; charset=utf-8',
            'Cache-Control' => 'no-cache',
            'Service-Worker-Allowed' => '/',
        ]);
    }
}
