<?php

declare(strict_types=1);

namespace App\Modules\Desktop\Http\Controllers\Api;

use App\Modules\Desktop\Models\Device;
use App\Modules\Desktop\Services\DeviceService;
use App\Modules\Desktop\Services\ProfileService;
use App\Modules\Desktop\Services\SyncService;
use App\Support\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class AuthController extends ApiController
{
    public function __construct(
        private readonly DeviceService $devices,
        private readonly ProfileService $profiles,
        private readonly SyncService $sync,
    ) {}

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
            'device.uid' => ['required', 'uuid'],
            'device.name' => ['required', 'string', 'max:120'],
            'device.platform' => ['nullable', 'string', 'max:40'],
            'device.app_version' => ['nullable', 'string', 'max:20'],
        ]);

        $result = $this->devices->register($validated['email'], $validated['password'], $validated['device']);

        return $this->created([
            'token' => $result['token'],
            'device' => ['id' => $result['device']->id, 'uid' => $result['device']->uid, 'code' => $result['device']->code],
            ...$this->profiles->for($result['user'], $result['doctor']),
            'cursor' => 0,
            'head' => $this->sync->head($result['doctor']->id),
        ]);
    }

    public function profile(Request $request): JsonResponse
    {
        $device = $this->device($request);

        return $this->ok($this->profiles->for($request->user(), $device->doctor));
    }

    public function logout(Request $request): JsonResponse
    {
        $this->devices->revoke($this->device($request));

        return $this->ok(['revoked' => true]);
    }

    private function device(Request $request): Device
    {
        return $request->attributes->get('device');
    }
}
