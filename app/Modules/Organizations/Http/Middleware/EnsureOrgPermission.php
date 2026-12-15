<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Http\Middleware;

use App\Modules\Organizations\Enums\OrgPermission;
use App\Modules\Organizations\Support\OrgScope;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureOrgPermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        abort_unless(app(OrgScope::class)->can(OrgPermission::from($permission)), 403);

        return $next($request);
    }
}
