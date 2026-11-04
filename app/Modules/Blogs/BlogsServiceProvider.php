<?php

declare(strict_types=1);

namespace App\Modules\Blogs;

use App\Modules\Blogs\Sitemap\BlogSitemapSource;
use App\Support\Modules\ModuleServiceProvider;

final class BlogsServiceProvider extends ModuleServiceProvider
{
    protected function module(): string
    {
        return 'Blogs';
    }

    public function register(): void
    {
        $this->app->tag([BlogSitemapSource::class], 'sitemap.sources');
    }
}
