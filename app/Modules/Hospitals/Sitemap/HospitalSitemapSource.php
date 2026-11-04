<?php

declare(strict_types=1);

namespace App\Modules\Hospitals\Sitemap;

use App\Modules\Hospitals\Models\Hospital;
use App\Modules\Seo\Contracts\SitemapSource;
use App\Modules\Seo\Sitemap\SitemapEntry;

final class HospitalSitemapSource implements SitemapSource
{
    public function key(): string
    {
        return 'hospitals';
    }

    public function entries(): iterable
    {
        foreach (Hospital::query()->select(['id', 'slug', 'updated_at'])->orderBy('id')->lazyById(500) as $hospital) {
            yield new SitemapEntry('hospitals.show', ['hospital' => $hospital->slug], $hospital->updated_at, 0.6);
        }
    }
}
