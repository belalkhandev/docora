<?php

declare(strict_types=1);

namespace App\Modules\Doctors\Sitemap;

use App\Modules\Doctors\Models\Doctor;
use App\Modules\Seo\Contracts\SitemapSource;
use App\Modules\Seo\Sitemap\SitemapEntry;

final class DoctorSitemapSource implements SitemapSource
{
    public function key(): string
    {
        return 'doctors';
    }

    public function entries(): iterable
    {
        foreach (Doctor::query()->published()->select(['id', 'slug', 'updated_at'])->orderBy('id')->lazyById(1000) as $doctor) {
            yield new SitemapEntry('doctors.show', ['doctor' => $doctor->slug], $doctor->updated_at, 0.8);
        }
    }
}
