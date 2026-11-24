<?php

declare(strict_types=1);

namespace App\Modules\Ai\Http\Middleware;

use App\Modules\Portal\Http\Middleware\EnsurePatientSession;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The chat and voice assistant cost money per call, so only a logged in user or patient may use them.
 */
final class RequireAssistantLogin
{
    public static function allows(Request $request): bool
    {
        return $request->user() !== null || ($request->hasSession() && $request->session()->has(EnsurePatientSession::KEY));
    }

    public function handle(Request $request, Closure $next): Response
    {
        if (! self::allows($request)) {
            return response()->json([
                'message' => 'Log in to use the AI assistant.',
                'code' => 'login_required',
            ], 401);
        }

        return $next($request);
    }
}
