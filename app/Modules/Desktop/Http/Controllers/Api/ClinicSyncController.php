<?php

namespace App\Modules\Desktop\Http\Controllers\Api;

use App\Modules\Auth\Services\ImpersonationService;
use App\Modules\Desktop\Models\Device;
use App\Modules\Desktop\Services\ClinicProfileService;
use App\Modules\Desktop\Services\ClinicSyncService;
use App\Modules\Desktop\Services\DeviceService;
use App\Modules\Desktop\Services\SyncService;
use App\Modules\Organizations\Enums\OrgPermission;
use App\Modules\Organizations\Support\OrgScope;
use App\Support\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The calls of the doctors' devices, for a front desk computer. */
final class ClinicSyncController extends ApiController
{
    public function __construct(
        private readonly ClinicSyncService $clinic,
        private readonly ClinicProfileService $profiles,
        private readonly DeviceService $devices,
        private readonly SyncService $sync,
    ) {}

    public function register(Request $request, OrgScope $scope): JsonResponse
    {
        $validated = $request->validate(AuthController::DEVICE_RULES);

        abort_if(! $request->hasSession() || $request->session()->has(ImpersonationService::SESSION_KEY), 403);
        abort_unless($scope->mayUse(OrgPermission::AppointmentsView) || $scope->mayUse(OrgPermission::BillsManage), 403, __('desktop::messages.nothing_offline'));

        $device = $this->devices->registerClinicBrowser($request->user(), $scope, $request->session()->getId(), $validated['device']);

        return $this->created([
            'device' => ['id' => $device->id, 'uid' => $device->uid, 'code' => $device->code],
            ...$this->profiles->for($request->user(), $scope, $device),
            'cursor' => 0,
            'head' => $this->clinic->head($device, $scope),
            'offline_days' => SyncService::OFFLINE_DAYS,
        ]);
    }

    public function profile(Request $request, OrgScope $scope): JsonResponse
    {
        return $this->ok($this->profiles->for($request->user(), $scope, $this->device($request)));
    }

    public function pull(Request $request, OrgScope $scope): JsonResponse
    {
        $validated = $request->validate(SyncController::PULL_RULES);

        return $this->ok($this->clinic->pull($this->device($request), $scope, (int) ($validated['cursor'] ?? 0), (int) ($validated['limit'] ?? 200)));
    }

    public function push(Request $request, OrgScope $scope): JsonResponse
    {
        return $this->ok($this->clinic->push($this->device($request), $scope, $request->validate(SyncController::PUSH_RULES)['changes']));
    }

    public function status(Request $request): JsonResponse
    {
        $device = $this->device($request);

        return $this->ok([...$this->sync->status($device, $request->validate(SyncController::STATUS_RULES)), 'takes_bookings' => $device->takes_bookings]);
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
