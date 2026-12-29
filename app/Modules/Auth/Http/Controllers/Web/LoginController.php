<?php

namespace App\Modules\Auth\Http\Controllers\Web;

use App\Modules\Auth\Data\LoginData;
use App\Modules\Auth\Services\AuthService;
use App\Modules\Seo\Services\SeoBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

final class LoginController extends Controller
{
    public function create(Request $request, SeoBuilder $seo): View
    {
        $professional = $this->opensForProfessional($request);

        $seo->title(__($professional ? 'auth::messages.login_page.title' : 'auth::messages.patient_login.title'))->noindex();

        return view('auth::login', ['professional' => $professional]);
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

    /** Doctors and organizations come first. Only someone who chose the patient form, or made a mistake in it, gets that one. */
    private function opensForProfessional(Request $request): bool
    {
        if ($request->has('as')) {
            return $request->query('as') !== 'patient';
        }

        return ! $request->session()->hasOldInput('phone');
    }
}
