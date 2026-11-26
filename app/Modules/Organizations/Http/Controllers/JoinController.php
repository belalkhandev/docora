<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Http\Controllers;

use App\Modules\Auth\Enums\UserRole;
use App\Modules\Organizations\Services\InvitationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * The link in the invitation SMS. The token is kept in the session and claimed when the doctor opens their organizations page,
 * so it survives signing up or logging in first.
 */
final class JoinController extends Controller
{
    public function __invoke(Request $request, string $token): RedirectResponse
    {
        $request->session()->put(InvitationService::TOKEN_SESSION_KEY, $token);
        $target = url('/dashboard/organizations');
        $user = $request->user();

        if ($user === null) {
            $request->session()->put('url.intended', $target);

            return redirect()->to(locale_route('register'))->with('status', 'Create your doctor account, or log in if you already have one, to see your invitation.');
        }

        abort_unless($user->hasRole(UserRole::Doctor), 403);

        return redirect()->to($target);
    }
}
