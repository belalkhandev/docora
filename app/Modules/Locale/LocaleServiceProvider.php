<?php

declare(strict_types=1);

namespace App\Modules\Locale;

use App\Modules\Locale\Services\LocaleService;
use App\Support\Modules\ModuleServiceProvider;
use Closure;
use Illuminate\Support\Facades\Route;

final class LocaleServiceProvider extends ModuleServiceProvider
{
    protected function module(): string
    {
        return 'Locale';
    }

    public function boot(): void
    {
        parent::boot();

        // Route-level middleware such as auth runs before SetLocale, so start from the URL default.
        $this->app->setLocale(config('docora.default_locale'));
    }

    public function register(): void
    {
        $this->app->singleton(LocaleService::class);

        Route::macro('localized', function (Closure $routes): void {
            Route::group([], $routes);

            foreach (app(LocaleService::class)->alternativeLocales() as $locale) {
                Route::prefix($locale)->name($locale.'.')->group($routes);
            }
        });
    }
}
