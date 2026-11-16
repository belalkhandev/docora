<?php

declare(strict_types=1);

namespace App\Modules\Auth\Http\Middleware;

use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Services\ImpersonationService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureContactsVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && $user->hasRole(UserRole::Doctor) && ! $user->hasVerifiedContacts() && ! $request->session()->has(ImpersonationService::SESSION_KEY)) {
            return redirect()->to(locale_route('verification.show'));
        }

        return $next($request);
    }
}
