<?php

namespace App\Modules\Auth\Http\Controllers\Api\V1;

use App\Modules\Auth\Services\DeviceTokens;
use App\Support\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Laravel\Sanctum\PersonalAccessToken;

final class DeviceController extends ApiController
{
    public function __construct(private readonly DeviceTokens $devices) {}

    public function store(Request $request): JsonResponse
    {
        $signIn = $request->user()->currentAccessToken();
        $device = $this->devices->register($request, [
            'user_id' => $request->user()->id,
            'personal_access_token_id' => $signIn instanceof PersonalAccessToken ? $signIn->getKey() : null,
        ]);

        return $this->ok(['id' => $device->id, 'platform' => $device->platform], $device->wasRecentlyCreated ? 201 : 200);
    }

    public function destroy(Request $request): Response
    {
        $this->devices->forget($request, ['user_id' => $request->user()->id]);

        return $this->noContent();
    }
}
