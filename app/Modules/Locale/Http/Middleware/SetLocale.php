<?php

declare(strict_types=1);

namespace App\Modules\Locale\Http\Middleware;

use App\Modules\Locale\Services\LocaleService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class SetLocale
{
    public function __construct(private readonly LocaleService $locales) {}

    public function handle(Request $request, Closure $next): Response
    {
        app()->setLocale($this->locales->fromRequest($request));

        return $next($request);
    }
}
