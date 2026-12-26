<?php

namespace App\Modules\Portal;

use App\Support\Modules\ModuleServiceProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

final class PortalServiceProvider extends ModuleServiceProvider
{
    public function boot(): void
    {
        parent::boot();

        RateLimiter::for('patient', fn (Request $request) => Limit::perMinute(120)->by((string) $request->bearerToken()));
    }

    protected function module(): string
    {
        return 'Portal';
    }
}
