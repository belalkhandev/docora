<?php

namespace App\Modules\Site;

use App\Modules\Site\Console\MoveFilesToR2Command;
use App\Modules\Site\Http\Controllers\PublicFileController;
use App\Support\Http\Middleware\SecurityHeaders;
use App\Support\Modules\ModuleServiceProvider;
use Illuminate\Support\Facades\Route;

final class SiteServiceProvider extends ModuleServiceProvider
{
    protected function module(): string
    {
        return 'Site';
    }

    public function boot(): void
    {
        parent::boot();

        if ($this->app->runningInConsole()) {
            $this->commands([MoveFilesToR2Command::class]);
        }

        if (! $this->app->routesAreCached()) {
            // Without the "web" group: a picture needs no session, and a cookie would keep browsers from saving it.
            Route::get('/storage/{path}', PublicFileController::class)
                ->where('path', PublicFileController::PATH)
                ->middleware(SecurityHeaders::class)
                ->name('files.public');
        }
    }
}
