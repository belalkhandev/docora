<?php

declare(strict_types=1);

namespace App\Modules\Auth\Http\Controllers\Web;

use App\Modules\Auth\Data\LoginData;
use App\Modules\Auth\Services\AuthService;
use App\Modules\Seo\Services\SeoBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

final class LoginController extends Controller
{
    public function create(SeoBuilder $seo): View
    {
        $seo->title('Doctor login')->noindex();

        return view('auth::login');
    }

    public function store(LoginData $data, AuthService $auth): RedirectResponse
    {
        $user = $auth->loginWeb($data);

        return redirect()->intended($user->role->homePath());
    }

    public function destroy(AuthService $auth): RedirectResponse
    {
        $auth->logoutWeb();

        return redirect(locale_route('home'));
    }
}
