<?php

declare(strict_types=1);

namespace App\Modules\Seo\Http\Middleware;

use App\Modules\Seo\Services\SeoBuilder;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class ResetSeoBuilder
{
    public function __construct(private readonly SeoBuilder $seo) {}

    public function handle(Request $request, Closure $next): Response
    {
        $this->seo->reset();

        return $next($request);
    }
}
