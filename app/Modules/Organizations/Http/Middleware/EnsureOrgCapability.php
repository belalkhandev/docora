<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Http\Middleware;

use App\Modules\Organizations\Enums\OrgCapability;
use App\Modules\Organizations\Support\OrgScope;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Hides features the organization's type does not offer, such as medicines for a diagnostic centre. */
final class EnsureOrgCapability
{
    public function handle(Request $request, Closure $next, string $capability): Response
    {
        abort_unless(app(OrgScope::class)->organization->type->can(OrgCapability::from($capability)), 404);

        return $next($request);
    }
}
