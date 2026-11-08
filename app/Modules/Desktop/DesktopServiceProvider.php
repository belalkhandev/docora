<?php

declare(strict_types=1);

namespace App\Modules\Desktop;

use App\Modules\Desktop\Services\SyncRecorder;
use App\Modules\Desktop\Support\SyncContext;
use App\Modules\Desktop\Syncers\SyncerRegistry;
use App\Support\Modules\ModuleServiceProvider;

final class DesktopServiceProvider extends ModuleServiceProvider
{
    protected function module(): string
    {
        return 'Desktop';
    }

    public function register(): void
    {
        $this->app->singleton(SyncContext::class);
        $this->app->singleton(SyncRecorder::class);
        $this->app->singleton(SyncerRegistry::class);
    }
}
