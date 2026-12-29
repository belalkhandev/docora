<?php

namespace App\Modules\Catalog\Sitemap;

use App\Modules\Catalog\Models\Area;
use App\Modules\Catalog\Models\Specialty;
use App\Modules\Seo\Contracts\SitemapSource;
use App\Modules\Seo\Sitemap\SitemapEntry;

final class PagesSitemapSource implements SitemapSource
{
    public function key(): string
    {
        return 'pages';
    }

    public function entries(): iterable
    {
        yield new SitemapEntry('home', priority: 1.0);
        yield new SitemapEntry('doctors.index', priority: 0.9);
        yield new SitemapEntry('hospitals.index', priority: 0.7);
        yield new SitemapEntry('blog.index', priority: 0.6);
        yield new SitemapEntry('ai.assistant', priority: 0.5);
        yield new SitemapEntry('join', priority: 0.7);
        yield new SitemapEntry('join.organization', priority: 0.7);
        yield new SitemapEntry('contact', priority: 0.4);
        yield new SitemapEntry('privacy', priority: 0.3);
        yield new SitemapEntry('refund', priority: 0.3);

        foreach (array_keys(config('docora.services')) as $service) {
            yield new SitemapEntry('services.show', ['service' => $service], priority: 0.6);
        }

        foreach (Specialty::query()->where('doctors_count', '>', 0)->get(['slug']) as $specialty) {
            yield new SitemapEntry('specialties.show', ['specialty' => $specialty->slug], priority: 0.8);
        }

        foreach (Area::query()->where('doctors_count', '>', 0)->with('city:id,slug')->get(['id', 'city_id', 'slug']) as $area) {
            yield new SitemapEntry('areas.show', ['city' => $area->city->slug, 'area' => $area->slug], priority: 0.7);
        }
    }
}
