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
            $user = $request->user()?->id;
            $who = $user ?: $request->ip();

            if ($request->is(...self::DOWNLOADS)) {
                return Limit::perMinute(300)->by("download:{$who}");
            }

            // The phone apps ask for everything, such as each search and each save while a prescription is written.
            return $user ? Limit::perMinute(300)->by("user:{$user}") : Limit::perMinute(60)->by($who);
        });
    }
}
