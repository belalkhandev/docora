<?php

declare(strict_types=1);

namespace App\Modules\Auth\Http\Controllers\Web;

use App\Modules\Auth\Services\ContactVerificationService;
use App\Modules\Seo\Services\SeoBuilder;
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

        $seo->title('Verify your account')->noindex();

        return view('auth::verify', [
            'email' => $this->verification->maskedEmail($user),
            'phone' => $this->verification->maskedPhone($user),
            'wait' => $this->verification->secondsUntilResend($user),
        ]);
    }

    public function verify(Request $request): RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'digits:6']], [
            'code.required' => 'Enter the 6-digit code.',
            'code.digits' => 'Enter all 6 digits of the code.',
        ]);
        $user = $request->user();

        if (! $this->verification->verify($user, $data['code'])) {
            return back()->withErrors(['code' => 'That code is wrong or has expired. Request a new one.']);
        }

        return redirect($user->role->homePath())->with('status', 'Your account is verified. Complete your profile to go live.');
    }

    public function resend(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedContacts()) {
            return redirect($user->role->homePath());
        }

        $wait = $this->verification->secondsUntilResend($user);

        if ($wait > 0) {
            return back()->withErrors(['code' => "Please wait {$wait} seconds before requesting another code."]);
        }

        $this->verification->issue($user);

        return back()->with('status', 'A new code was sent to your email and phone.');
    }
}
