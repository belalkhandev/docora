<?php

namespace App\Modules\Ai\Http\Controllers\Api\V1;

use App\Modules\Portal\Http\Middleware\EnsurePatientSession;
use App\Modules\Portal\Services\PortalOtpService;
use App\Modules\Sms\Support\SmsNumbers;
use App\Support\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

final class AssistantLoginController extends ApiController
{
    private const string PENDING = 'assistant.pending';

    public function __construct(private readonly PortalOtpService $otp) {}

    public function send(Request $request): JsonResponse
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
            $wait = $this->otp->secondsUntilResend($phone);
        }

        $request->session()->put(self::PENDING, $phone);

        return $this->ok(['phone' => $phone, 'resend_in' => $wait]);
    }

    public function verify(Request $request): JsonResponse
    {
        $phone = $request->session()->get(self::PENDING);

        if ($phone === null) {
            throw ValidationException::withMessages(['code' => 'Ask for a new code first.']);
        }

        $request->validate(['code' => ['required', 'string', 'max:10']]);

        if (! $this->otp->verify($phone, (string) $request->input('code'))) {
            throw ValidationException::withMessages(['code' => __('auth::messages.portal.wrong')]);
        }

        $request->session()->regenerate();
        $request->session()->forget(self::PENDING);
        $request->session()->put(EnsurePatientSession::KEY, $phone);

        return $this->ok(['authenticated' => true, 'csrf_token' => csrf_token()]);
    }
}
