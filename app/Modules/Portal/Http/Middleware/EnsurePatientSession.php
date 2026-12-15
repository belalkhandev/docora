<?php

declare(strict_types=1);

namespace App\Modules\Portal\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

final class EnsurePatientSession
{
    public const string KEY = 'portal.phone';

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->session()->has(self::KEY)) {
            return $request->header('X-Inertia') ? Inertia::location(route('portal.login')) : redirect()->route('portal.login');
        }

        return $next($request);
    }
}
