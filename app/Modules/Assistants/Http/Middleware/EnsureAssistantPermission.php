<?php

declare(strict_types=1);

namespace App\Modules\Assistants\Http\Middleware;

use App\Modules\Assistants\Enums\AssistantPermission;
use App\Modules\Doctors\Support\DoctorScopeResolver;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final readonly class EnsureAssistantPermission
{
    public function __construct(private DoctorScopeResolver $scopes) {}

    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $scope = $this->scopes->resolve($request->user());

        abort_unless($scope->can(...array_map(AssistantPermission::from(...), $permissions)), 403);

        return $next($request);
    }
}
