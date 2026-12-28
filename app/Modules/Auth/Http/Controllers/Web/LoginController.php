<?php

namespace App\Modules\Auth\Http\Controllers\Web;

use App\Modules\Auth\Data\LoginData;
use App\Modules\Auth\Services\AuthService;
use App\Modules\Portal\Http\Middleware\EnsurePatientSession;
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

    /** Patients come here most. Someone stopped at a page of a doctor or an organization, or whose password was wrong, gets their own form. */
    private function opensForProfessional(Request $request): bool
    {
        if ($request->has('as')) {
            return $request->query('as') === 'doctor';
        }

        if ($request->session()->hasOldInput('phone')) {
            return false;
        }

        return $request->session()->hasOldInput('email')
            || $request->session()->has('url.intended')
            || $request->session()->has(EnsurePatientSession::KEY);
    }
}
