<?php

namespace App\Modules\Auth\Http\Controllers\Web;

use App\Modules\Auth\Data\LoginData;
use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Services\AuthService;
use App\Modules\Seo\Services\SeoBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

final class AdminLoginController extends Controller
{
    public function create(SeoBuilder $seo): View
    {
        $seo->title(__('auth::messages.admin_login.title'))->noindex();

        return view('auth::admin-login');
    }

    public function store(Request $request, LoginData $data, AuthService $auth): JsonResponse|RedirectResponse
    {
        $auth->loginWeb($data, asAdmin: true);

        $wanted = (string) $request->session()->pull('url.intended');
        $next = str_starts_with($wanted, url('/admin').'/') ? $wanted : UserRole::Admin->homePath();

        return $request->expectsJson() ? response()->json(['data' => ['redirect' => $next]]) : redirect($next);
    }
}
