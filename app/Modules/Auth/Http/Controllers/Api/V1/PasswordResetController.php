<?php

namespace App\Modules\Auth\Http\Controllers\Api\V1;

use App\Modules\Auth\Services\PasswordResetService;
use App\Modules\Sms\Support\OtpCode;
use App\Modules\Sms\Support\SmsNumbers;
use App\Support\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

final class PasswordResetController extends ApiController
{
    public function __construct(private readonly PasswordResetService $resets) {}

    public function send(Request $request): JsonResponse
    {
        return $this->ok(['resend_in' => $this->resets->send($this->phone($request))]);
    }

    public function reset(Request $request): Response
    {
        $phone = $this->phone($request);
        $data = $request->validate([
            'code' => ['required', 'digits:'.OtpCode::LENGTH],
            'password' => ['required', 'string', 'min:8', 'max:255', 'confirmed'],
        ]);

        if (! $this->resets->reset($phone, $data['code'], $data['password'])) {
            throw ValidationException::withMessages(['code' => __('sms::messages.otp_wrong')]);
        }

        return $this->noContent();
    }

    private function phone(Request $request): string
    {
        $phone = $request->validate(['phone' => ['required', 'string', 'max:25']])['phone'];

        return SmsNumbers::normalize($phone) ?? throw ValidationException::withMessages(['phone' => __('sms::messages.otp_phone')]);
    }
}
