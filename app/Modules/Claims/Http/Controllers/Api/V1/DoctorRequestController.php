<?php

namespace App\Modules\Claims\Http\Controllers\Api\V1;

use App\Modules\Claims\Data\ClaimData;
use App\Modules\Claims\Data\ReportData;
use App\Modules\Claims\Services\DoctorRequestService;
use App\Support\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class DoctorRequestController extends ApiController
{
    public function __construct(private readonly DoctorRequestService $requests) {}

    public function code(string $doctor, Request $request): JsonResponse
    {
        $validated = $request->validate(['phone' => ['required', 'string', 'max:20']]);

        return $this->ok(['resend_in' => $this->requests->sendCode($doctor, $validated['phone'])]);
    }

    public function claim(string $doctor, ClaimData $data): JsonResponse
    {
        $this->requests->claim($doctor, $data);

        return $this->created(['redirect' => locale_route('doctors.claim', ['doctor' => $doctor]).'?sent=1']);
    }

    public function report(string $doctor, ReportData $data): JsonResponse
    {
        $this->requests->report($doctor, $data);

        return $this->created(['redirect' => locale_route('doctors.report', ['doctor' => $doctor]).'?sent=1']);
    }
}
