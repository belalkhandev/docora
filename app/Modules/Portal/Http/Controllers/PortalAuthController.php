<?php

namespace App\Modules\Portal\Http\Controllers;

use App\Modules\Portal\Http\Middleware\EnsurePatientSession;
use App\Modules\Portal\Services\PortalOtpService;
use App\Modules\Seo\Services\SeoBuilder;
use App\Modules\Sms\Support\SmsNumbers;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

final class PortalAuthController
{
    private const string PENDING = 'portal.pending';

    public function __construct(private readonly PortalOtpService $otp) {}

    public function login(Request $request): SymfonyResponse
    {
        if ($request->session()->has(EnsurePatientSession::KEY)) {
            return redirect()->route('portal.home');
        }

        return Inertia::location(locale_route('login', ['as' => 'patient']));
    }

    public function send(Request $request): RedirectResponse
    {
        $phone = SmsNumbers::normalize((string) $request->input('phone'));

        if ($phone === null) {
            throw ValidationException::withMessages(['phone' => __('auth::messages.patient_login.phone_invalid')]);
        }

        $wait = $this->otp->secondsUntilResend($phone);

        if ($wait > 0 && $request->session()->get(self::PENDING) !== $phone) {
            throw ValidationException::withMessages(['phone' => __('auth::messages.patient_login.wait', ['seconds' => ui_number($wait, 0)])]);
        }

        if ($wait === 0) {
            $this->otp->issue($phone);
        }

        $request->session()->put(self::PENDING, $phone);

        return redirect()->route('portal.verify');
    }

    public function verifyForm(Request $request, SeoBuilder $seo): View|RedirectResponse
    {
        $phone = $request->session()->get(self::PENDING);

        if ($phone === null) {
            return redirect()->route('portal.login');
        }

        $seo->title(__('auth::messages.portal.enter'))->noindex();

        return view('portal::verify', ['phone' => $phone, 'resendIn' => $this->otp->secondsUntilResend($phone)]);
    }

    public function verify(Request $request): SymfonyResponse
    {
        $phone = $request->session()->get(self::PENDING);

        if ($phone === null) {
            return redirect()->route('portal.login');
        }

        $request->validate(['code' => ['required', 'string', 'max:10']]);

        if (! $this->otp->verify($phone, (string) $request->input('code'))) {
            throw ValidationException::withMessages(['code' => __('auth::messages.portal.wrong')]);
        }

        $request->session()->regenerate();
        $request->session()->forget(self::PENDING);
        $request->session()->put(EnsurePatientSession::KEY, $phone);

        return Inertia::location(route('portal.home'));
    }

    public function logout(Request $request): SymfonyResponse
    {
        $request->session()->forget([EnsurePatientSession::KEY, self::PENDING]);
        $request->session()->regenerate();

        return Inertia::location(route('portal.login'));
    }
}
