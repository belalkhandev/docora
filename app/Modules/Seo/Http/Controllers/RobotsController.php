<?php

declare(strict_types=1);

namespace App\Modules\Seo\Http\Controllers;

use Illuminate\Http\Response;
use Illuminate\Routing\Controller;

final class RobotsController extends Controller
{
    public function __invoke(): Response
    {
        $lines = [
            'User-agent: *',
            'Disallow: /dashboard',
            'Disallow: /admin',
            'Disallow: /api',
            'Disallow: /login',
            'Disallow: /register',
            'Allow: /',
            '',
            'Sitemap: '.url('/sitemap.xml'),
        ];

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
