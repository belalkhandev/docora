<?php

namespace App\Modules\Portal\Http\Controllers\Api\V1;

use App\Modules\Portal\Actions\DeletePatientAccountAction;
use App\Modules\Portal\Models\PatientSession;
use App\Modules\Portal\Services\PatientSessions;
use App\Modules\Portal\Services\PortalOtpService;
use App\Modules\Portal\Services\PortalRecords;
use App\Modules\Sms\Support\SmsNumbers;
use App\Support\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

final class PatientAuthController extends ApiController
{
    public function __construct(private readonly PortalOtpService $otp, private readonly PatientSessions $sessions) {}

    public function send(Request $request): JsonResponse
    {
        $phone = $this->phone($request);

        // Asking again too soon is not a problem: the code that was sent still works.
        if ($this->otp->secondsUntilResend($phone) === 0) {
            $this->otp->issue($phone, anyone: true);
        }

        return $this->ok(['phone' => $phone, 'resend_in' => $this->otp->secondsUntilResend($phone)]);
    }

    public function verify(Request $request): JsonResponse
    {
        $phone = $this->phone($request);
        $validated = $request->validate(['code' => ['required', 'string', 'max:10'], 'device_name' => ['nullable', 'string', 'max:100']]);

        if (! $this->otp->verify($phone, $validated['code'])) {
            throw ValidationException::withMessages(['code' => __('sms::messages.otp_wrong')]);
        }

        return $this->created(['token' => $this->sessions->start($phone, $validated['device_name'] ?? null)]);
    }

    public function me(PatientSession $session, PortalRecords $records): JsonResponse
    {
        $family = $records->family($session->phone);

        return $this->ok([
            'phone' => $session->phone,
            'name' => $records->holderName($family, $session->phone),
            'people' => $records->people($family),
        ]);
    }

    public function logout(PatientSession $session): Response
    {
        $session->delete();

        return $this->noContent();
    }

    public function destroy(PatientSession $session, DeletePatientAccountAction $delete): Response
    {
        $delete->handle($session->phone);

        return $this->noContent();
    }

    private function phone(Request $request): string
    {
        $request->validate(['phone' => ['required', 'string', 'max:20']]);

        return SmsNumbers::normalize($request->input('phone')) ?? throw ValidationException::withMessages(['phone' => __('sms::messages.otp_phone')]);
    }
}
