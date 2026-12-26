<?php

namespace App\Modules\Portal\Http\Middleware;

use App\Modules\Portal\Models\PatientSession;
use App\Modules\Portal\Services\PatientSessions;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final readonly class EnsurePatientToken
{
    public function __construct(private PatientSessions $sessions) {}

    public function handle(Request $request, Closure $next): Response
    {
        $session = $this->sessions->find($request->bearerToken()) ?? throw new AuthenticationException;

        app()->instance(PatientSession::class, $session);

        return $next($request);
    }
}
