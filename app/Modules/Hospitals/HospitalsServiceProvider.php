<?php

declare(strict_types=1);

namespace App\Modules\Hospitals;

use App\Modules\Hospitals\Sitemap\HospitalSitemapSource;
use App\Support\Modules\ModuleServiceProvider;

final class HospitalsServiceProvider extends ModuleServiceProvider
{
    protected function module(): string
    {
        return 'Hospitals';
    }

    public function register(): void
    {
        $this->app->tag([HospitalSitemapSource::class], 'sitemap.sources');
    }
}
