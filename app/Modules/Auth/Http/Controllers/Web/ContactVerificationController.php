<?php

namespace App\Modules\Auth\Http\Controllers\Web;

use App\Modules\Auth\Services\ContactVerificationService;
use App\Modules\Seo\Services\SeoBuilder;
use App\Modules\Sms\Support\OtpCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

final class ContactVerificationController extends Controller
{
    public function __construct(private readonly ContactVerificationService $verification) {}

    public function show(Request $request, SeoBuilder $seo): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedContacts()) {
            return redirect($user->role->homePath());
        }

        $seo->title(__('auth::messages.verify_page.title'))->noindex();

        return view('auth::verify', [
            'email' => $this->verification->maskedEmail($user),
            'phone' => $this->verification->maskedPhone($user),
            'wait' => $this->verification->secondsUntilResend($user),
        ]);
    }

    public function verify(Request $request): RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'digits:'.OtpCode::LENGTH]], [
            'code.required' => __('auth::messages.verify_page.required'),
            'code.digits' => __('auth::messages.verify_page.digits'),
        ]);
        $user = $request->user();

        if (! $this->verification->verify($user, $data['code'])) {
            return back()->withErrors(['code' => __('auth::messages.verify_page.wrong')]);
        }

        return redirect($user->role->homePath())->with('status', __('auth::messages.verify_page.done'));
    }

    public function resend(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedContacts()) {
            return redirect($user->role->homePath());
        }

        $wait = $this->verification->secondsUntilResend($user);

        if ($wait > 0) {
            return back()->withErrors(['code' => __('auth::messages.verify_page.wait', ['seconds' => ui_number($wait, 0)])]);
        }

        $this->verification->issue($user);

        return back()->with('status', __('auth::messages.verify_page.sent'));
    }
}
