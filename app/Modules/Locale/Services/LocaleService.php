<?php

declare(strict_types=1);

namespace App\Modules\Locale\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

final class LocaleService
{
    public function supported(): array
    {
        return array_keys(config('docora.locales'));
    }

    public function default(): string
    {
        return config('docora.default_locale');
    }

    public function alternativeLocales(): array
    {
        return array_values(array_diff($this->supported(), [$this->default()]));
    }

    public function isSupported(string $locale): bool
    {
        return in_array($locale, $this->supported(), true);
    }

    public function openGraph(string $locale): string
    {
        return config("docora.locales.{$locale}.og");
    }

    public function fromRequest(Request $request): string
    {
        if ($request->is('api/*')) {
            return $request->getPreferredLanguage($this->supported()) ?? $this->default();
        }

        $segment = $request->segment(1);

        return in_array($segment, $this->alternativeLocales(), true) ? $segment : $this->default();
    }

    public function routeName(string $name, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return $locale === $this->default() ? $name : "{$locale}.{$name}";
    }

    public function baseName(string $name): string
    {
        foreach ($this->alternativeLocales() as $locale) {
            if (Str::startsWith($name, "{$locale}.")) {
                return Str::after($name, "{$locale}.");
            }
        }

        return $name;
    }

    public function route(string $name, mixed $parameters = [], bool $absolute = true, ?string $locale = null): string
    {
        return route($this->routeName($name, $locale), $parameters, $absolute);
    }

    public function alternates(Request $request): array
    {
        $route = $request->route();
        $name = $route?->getName();

        if ($name === null) {
            return [];
        }

        $base = $this->baseName($name);
        $parameters = $route->parameters();
        $urls = [];

        foreach ($this->supported() as $locale) {
            $localized = $this->routeName($base, $locale);

            if (Route::has($localized)) {
                $urls[$locale] = route($localized, $parameters);
            }
        }

        if (isset($urls[$this->default()])) {
            $urls['x-default'] = $urls[$this->default()];
        }

        return count($urls) > 1 ? $urls : [];
    }
}
