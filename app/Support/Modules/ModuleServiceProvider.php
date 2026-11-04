<?php

declare(strict_types=1);

namespace App\Support\Modules;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

abstract class ModuleServiceProvider extends ServiceProvider
{
    abstract protected function module(): string;

    public function boot(): void
    {
        $path = app_path('Modules/'.$this->module());
        $namespace = strtolower($this->module());

        $this->loadMigrationsFrom($path.'/Database/Migrations');
        $this->loadViewsFrom($path.'/Resources/views', $namespace);
        $this->loadTranslationsFrom($path.'/Resources/lang', $namespace);

        if (! $this->app->routesAreCached()) {
            $this->mapRoutes($path.'/Routes');
        }
    }

    private function mapRoutes(string $directory): void
    {
        if (is_file($web = $directory.'/web.php')) {
            Route::middleware('web')->group($web);
        }

        if (is_file($api = $directory.'/api.php')) {
            Route::middleware(['api', 'throttle:api'])
                ->prefix('api/v1')
                ->name('api.v1.')
                ->group($api);
        }
    }
}
