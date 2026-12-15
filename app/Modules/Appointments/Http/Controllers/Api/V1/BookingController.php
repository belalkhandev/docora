<?php

declare(strict_types=1);

namespace App\Modules\Appointments\Http\Controllers\Api\V1;

use App\Modules\Appointments\Data\AppointmentInputData;
use App\Modules\Appointments\Services\AppointmentService;
use App\Modules\Appointments\Services\BookingGuard;
use App\Support\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class BookingController extends ApiController
{
    public function __construct(private readonly AppointmentService $appointments, private readonly BookingGuard $guard) {}

    public function availability(int $chamber): JsonResponse
    {
        return $this->ok($this->appointments->availability($chamber));
    }

    public function code(Request $request): JsonResponse
    {
        $validated = $request->validate(['patient_phone' => ['required', 'string', 'max:20']]);

        if (! $this->guard->otpRequired()) {
            return $this->ok(['required' => false, 'resend_in' => 0]);
        }

        return $this->ok(['required' => true, 'resend_in' => $this->guard->sendCode($validated['patient_phone'])]);
    }

    public function store(AppointmentInputData $data, Request $request): JsonResponse
    {
        $request->validate(['website' => ['prohibited'], 'otp_code' => ['nullable', 'string', 'max:10']]);
        $user = $request->user('sanctum');

        return $this->created($this->guard->protect(
            $data->normalizedPhone(),
            $user,
            $request->input('otp_code'),
            fn () => $this->appointments->book($data, $user, 'api'),
        ));
    }
}
