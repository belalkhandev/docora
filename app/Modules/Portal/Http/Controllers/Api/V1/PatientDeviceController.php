<?php

namespace App\Modules\Portal\Http\Controllers\Api\V1;

use App\Modules\Auth\Services\DeviceTokens;
use App\Modules\Portal\Models\PatientSession;
use App\Support\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class PatientDeviceController extends ApiController
{
    public function __construct(private readonly DeviceTokens $devices) {}

    public function store(Request $request, PatientSession $session): JsonResponse
    {
        $device = $this->devices->register($request, ['patient_session_id' => $session->id]);

        return $this->ok(['id' => $device->id, 'platform' => $device->platform], $device->wasRecentlyCreated ? 201 : 200);
    }

    public function destroy(Request $request, PatientSession $session): Response
    {
        $this->devices->forget($request, ['patient_session_id' => $session->id]);

        return $this->noContent();
    }
}
