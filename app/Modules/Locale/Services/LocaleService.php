<?php

namespace App\Modules\Locale\Services;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Traits\Localizable;
use Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful;

final class LocaleService
{
    use Localizable;

    public const string COOKIE = 'locale';

    public function supported(): array
    {
        return array_keys(config('docora.locales'));
    }

    public function default(): string
    {
        return config('docora.default_locale');
    }

    public function isSupported(string $locale): bool
    {
        return in_array($locale, $this->supported(), true);
    }

    public function openGraph(string $locale): string
    {
        return config("docora.locales.{$locale}.og");
    }

    /** The visitor's saved choice, if any; the language is never part of the URL. */
    public function saved(Request $request): ?string
    {
        $saved = $request->cookie(self::COOKIE);

        return is_string($saved) && $this->isSupported($saved) ? $saved : null;
    }

    public function fromRequest(Request $request): string
    {
        if ($request->is('api/*')) {
            return $request->headers->has('Accept-Language')
                ? ($request->getPreferredLanguage($this->supported()) ?? config('docora.base_locale'))
                : config('docora.base_locale');
        }

        return $this->saved($request) ?? $this->default();
    }

    /**
     * Writes an SMS or email to a patient: in the language chosen on the website or set in the mobile app, or else in
     * the message language, which does not follow the default of the site.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $write
     * @return TResult
     */
    public function forMessage(Closure $write): mixed
    {
        $request = request();
        $isMobileApp = $request->is('api/*') && ! EnsureFrontendRequestsAreStateful::fromFrontend($request);
        $chosen = $isMobileApp ? app()->getLocale() : $this->saved($request);

        return $this->withLocale($chosen ?? config('docora.message_locale'), $write);
    }

    public function other(?string $locale = null): ?string
    {
        $locale ??= app()->getLocale();

        return collect($this->supported())->first(fn (string $item): bool => $item !== $locale);
    }

    public function switchUrl(string $locale): string
    {
        return route('locale.switch', $locale);
    }

    public function route(string $name, mixed $parameters = [], bool $absolute = true): string
    {
        return route($name, $parameters, $absolute);
    }
}
