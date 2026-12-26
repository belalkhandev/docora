<?php

namespace App\Modules\Organizations\Http\Middleware;

use App\Modules\Organizations\Support\OrgScope;
use App\Modules\Organizations\Support\OrgScopeResolver;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final readonly class EnsureOrgMember
{
    /** The app has no session, so it names the organization on every request. */
    public const string HEADER = 'X-Docora-Organization';

    public function __construct(private OrgScopeResolver $scopes) {}

    public function handle(Request $request, Closure $next): Response
    {
        $chosen = $request->header(self::HEADER);
        $scope = $chosen === null ? $this->scopes->resolve($request->user()) : $this->scopes->inOrganization($request->user(), (int) $chosen);

        abort_if($scope === null, 403);
        abort_if($scope->organization->isSuspended(), 403, __('organizations::messages.suspended'));

        app()->instance(OrgScope::class, $scope);

        return $next($request);
    }
}
