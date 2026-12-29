<?php

namespace App\Modules\Auth\Http\Middleware;

use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Services\AuthService;
use App\Modules\Auth\Services\ImpersonationService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EndIdleAdminLogin
{
    public const string SEEN_AT = 'admin_seen_at';

    public function __construct(private readonly AuthService $auth) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->hasSession() || ! $this->belongsToAdmin($request)) {
            return $next($request);
        }

        $endsBefore = now()->subMinutes(config('docora.admin_login_minutes'))->getTimestamp();

        if ($request->session()->get(self::SEEN_AT, PHP_INT_MAX) < $endsBefore) {
            $this->auth->logoutWeb();

            return $next($request);
        }

        $request->session()->put(self::SEEN_AT, now()->getTimestamp());

        return $next($request);
    }

    private function belongsToAdmin(Request $request): bool
    {
        return $request->session()->has(ImpersonationService::SESSION_KEY) || $request->user()?->hasRole(UserRole::Admin) === true;
    }
}
