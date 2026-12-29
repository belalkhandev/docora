<?php

namespace App\Modules\Doctors;

use App\Modules\Doctors\Console\ImportDoctorsCommand;
use App\Modules\Doctors\Sitemap\DoctorSitemapSource;
use App\Modules\Doctors\Support\DoctorScope;
use App\Modules\Doctors\Support\DoctorScopeResolver;
use App\Support\Modules\ModuleServiceProvider;

final class DoctorsServiceProvider extends ModuleServiceProvider
{
    public function boot(): void
    {
        parent::boot();

        if ($this->app->runningInConsole()) {
            $this->commands([ImportDoctorsCommand::class]);
        }
    }

    protected function module(): string
    {
        return 'Doctors';
    }

    public function register(): void
    {
        $this->app->tag([DoctorSitemapSource::class], 'sitemap.sources');

        $this->app->bind(
            DoctorScope::class,
            fn ($app): DoctorScope => $app->make(DoctorScopeResolver::class)->resolve($app['request']->user()),
        );
    }
}
