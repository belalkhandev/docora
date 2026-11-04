<?php

declare(strict_types=1);

namespace App\Modules\Catalog;

use App\Modules\Catalog\Services\CatalogService;
use App\Modules\Catalog\Sitemap\PagesSitemapSource;
use App\Support\Modules\ModuleServiceProvider;

final class CatalogServiceProvider extends ModuleServiceProvider
{
    protected function module(): string
    {
        return 'Catalog';
    }

    public function register(): void
    {
        $this->app->singleton(CatalogService::class);
        $this->app->tag([PagesSitemapSource::class], 'sitemap.sources');
    }
}
