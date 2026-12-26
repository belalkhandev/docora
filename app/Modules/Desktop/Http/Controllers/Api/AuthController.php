<?php

namespace App\Modules\Desktop\Http\Controllers\Api;

use App\Modules\Auth\Services\ImpersonationService;
use App\Modules\Desktop\Enums\SyncType;
use App\Modules\Desktop\Models\Device;
use App\Modules\Desktop\Services\DeviceService;
use App\Modules\Desktop\Services\ProfileService;
use App\Modules\Desktop\Services\SyncService;
use App\Modules\Doctors\Support\DoctorScope;
use App\Support\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;

final class AuthController extends ApiController
{
    private const array DEVICE_RULES = [
        'device.uid' => ['required', 'uuid'],
        'device.name' => ['required', 'string', 'max:120'],
        'device.platform' => ['nullable', 'string', 'max:40'],
        'device.app_version' => ['nullable', 'string', 'max:20'],
    ];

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
            ...self::DEVICE_RULES,
        ]);

        $result = $this->devices->register($validated['email'], $validated['password'], $validated['device']);

        return $this->created([
            'token' => $result['token'],
            'device' => ['id' => $result['device']->id, 'uid' => $result['device']->uid, 'code' => $result['device']->code],
            ...$this->profiles->for($result['user'], $result['doctor'], new DoctorScope($result['doctor']->id)),
            'cursor' => 0,
            'head' => $this->sync->head($result['doctor']->id),
        ]);
    }

    /** For the mobile app and for a browser, whose user has signed in already. */
    public function register(Request $request, DoctorScope $scope): JsonResponse
    {
        $validated = $request->validate(self::DEVICE_RULES);
        $token = $request->user()->currentAccessToken();

        abort_if(! $token instanceof PersonalAccessToken && (! $request->hasSession() || $request->session()->has(ImpersonationService::SESSION_KEY)), 403);

        $device = $token instanceof PersonalAccessToken
            ? $this->devices->registerSignedIn($request->user(), $scope, $token, $validated['device'])
            : $this->devices->registerBrowser($request->user(), $scope, $request->session()->getId(), $validated['device']);

        return $this->created([
            'device' => ['id' => $device->id, 'uid' => $device->uid, 'code' => $device->code],
            ...$this->profiles->forOffline($request->user(), $device->doctor, $scope),
            'cursor' => 0,
            'head' => $this->sync->head($device->doctor_id),
            'offline_days' => SyncService::OFFLINE_DAYS,
        ]);
    }

    /** For a phone whose sign-in ended. It erases its data only when the device was removed, not after a new password. */
    public function removed(string $uid): JsonResponse
    {
        return $this->ok(['removed' => $this->devices->isRemoved($uid)]);
    }

    public function profile(Request $request, DoctorScope $scope): JsonResponse
    {
        $device = $this->device($request);

        return $this->ok($device->protocol >= SyncType::OFFLINE_PROTOCOL
            ? $this->profiles->forOffline($request->user(), $device->doctor, $scope)
            : $this->profiles->for($request->user(), $device->doctor, $scope));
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
