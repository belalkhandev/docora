<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Http\Middleware;

use App\Modules\Organizations\Support\OrgScope;
use App\Modules\Organizations\Support\OrgScopeResolver;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final readonly class EnsureOrgMember
{
    public function __construct(private OrgScopeResolver $scopes) {}

    public function handle(Request $request, Closure $next): Response
    {
        $scope = $this->scopes->resolve($request->user());

        abort_if($scope === null, 403);
        abort_if($scope->organization->isSuspended(), 403, __('organizations::messages.suspended'));

        app()->instance(OrgScope::class, $scope);

        return $next($request);
    }
}
