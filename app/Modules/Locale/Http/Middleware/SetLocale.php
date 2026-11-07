<?php

declare(strict_types=1);

namespace App\Modules\Locale\Http\Middleware;

use App\Modules\Locale\Services\LocaleService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Response;

final class SetLocale
{
    private const string COOKIE = 'locale';

    public function __construct(private readonly LocaleService $locales) {}

    public function handle(Request $request, Closure $next): Response
    {
        app()->setLocale($this->resolve($request));

        if (($preferred = $this->preferredHome($request)) !== null) {
            return redirect($preferred);
        }

        $response = $next($request);

        $chosen = $request->query('lang');

        if ($request->isMethod('GET') && is_string($chosen) && $this->locales->isSupported($chosen)) {
            $response->headers->setCookie(new Cookie(self::COOKIE, $chosen, now()->addYear(), '/', null, $request->secure(), false, false, 'lax'));
        }

        return $response;
    }

    /** Dashboard and admin have no localized URLs: keep them in English unless the visitor picked a language. */
    private function resolve(Request $request): string
    {
        if (! $request->is('dashboard', 'dashboard/*', 'admin', 'admin/*')) {
            return $this->locales->fromRequest($request);
        }

        $saved = $request->cookie(self::COOKIE);

        return is_string($saved) && $this->locales->isSupported($saved) ? $saved : config('docora.base_locale');
    }

    /** A visitor who explicitly picked another language lands on its home page instead of the default one. */
    private function preferredHome(Request $request): ?string
    {
        if (! $request->isMethod('GET') || ! $request->routeIs('home') || $request->has('lang')) {
            return null;
        }

        $saved = $request->cookie(self::COOKIE);

        if (! is_string($saved) || $saved === $this->locales->default() || ! $this->locales->isSupported($saved)) {
            return null;
        }

        return $this->locales->route('home', locale: $saved);
    }
}
