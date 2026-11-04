<?php

declare(strict_types=1);

namespace App\Modules\Seo\Services;

use Illuminate\Support\Facades\Cache;

final class SitemapCache
{
    public function flush(): void
    {
        Cache::forget('sitemap.index');

        foreach (app()->tagged('sitemap.sources') as $source) {
            Cache::forget('sitemap.'.$source->key());
        }
    }
}
