<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

final class AppServiceProvider extends ServiceProvider
{
    /** Setting up a computer takes about 60 of these at once, so they are counted apart from everything else. */
    private const array DOWNLOADS = ['api/v1/desktop/bootstrap/*', 'api/v1/desktop/sync/pull', 'api/v1/desktop/clinic/sync/pull'];

    public function boot(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());

        RateLimiter::for('api', function (Request $request): Limit {
            $who = $request->user()?->id ?: $request->ip();

            return $request->is(...self::DOWNLOADS)
                ? Limit::perMinute(300)->by("download:{$who}")
                : Limit::perMinute(60)->by($who);
        });
    }
}
