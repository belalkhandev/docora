<?php

declare(strict_types=1);

namespace App\Modules\Locale\Services;

use Illuminate\Http\Request;

final class LocaleService
{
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
