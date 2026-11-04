<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

final class ModuleLoaderProvider extends ServiceProvider
{
    public function register(): void
    {
        foreach (config('modules', []) as $module) {
            $this->app->register("App\\Modules\\{$module}\\{$module}ServiceProvider");
        }
    }
}
