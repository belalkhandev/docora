<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureB2bEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless((bool) config('b2b.enabled'), 404);

        return $next($request);
    }
}
