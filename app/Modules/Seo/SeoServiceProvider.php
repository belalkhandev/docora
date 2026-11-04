<?php

declare(strict_types=1);

namespace App\Modules\Seo;

use App\Modules\Seo\Console\AddRedirectCommand;
use App\Modules\Seo\Http\Middleware\ApplyRedirects;
use App\Modules\Seo\Http\Middleware\ResetSeoBuilder;
use App\Modules\Seo\Services\SeoBuilder;
use App\Support\Modules\ModuleServiceProvider;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\View;

final class SeoServiceProvider extends ModuleServiceProvider
{
    protected function module(): string
    {
        return 'Seo';
    }

    public function register(): void
    {
        $this->app->scoped(SeoBuilder::class);
    }

    public function boot(): void
    {
        parent::boot();

        $router = $this->app->make(Router::class);
        $router->prependMiddlewareToGroup('web', ResetSeoBuilder::class);
        $router->pushMiddlewareToGroup('web', ApplyRedirects::class);

        View::composer('seo::head', fn (ViewContract $view) => $view->with('seo', app(SeoBuilder::class)->build()));

        if ($this->app->runningInConsole()) {
            $this->commands([AddRedirectCommand::class]);
        }
    }
}
