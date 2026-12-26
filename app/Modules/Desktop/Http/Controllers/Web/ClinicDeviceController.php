<?php

namespace App\Modules\Desktop\Http\Controllers\Web;

use App\Modules\Desktop\Models\Device;
use App\Modules\Desktop\Services\ClinicSyncService;
use App\Modules\Desktop\Services\DeviceService;
use App\Modules\Organizations\Services\OrgActivityLogger;
use App\Modules\Organizations\Support\OrgScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Inertia\Inertia;
use Inertia\Response;

final class ClinicDeviceController extends Controller
{
    public function __construct(
        private readonly DeviceService $devices,
        private readonly ClinicSyncService $sync,
        private readonly OrgActivityLogger $activity,
    ) {}

    public function index(Request $request, OrgScope $scope): Response
    {
        $devices = Device::query()->where('organization_id', $scope->organizationId())->with('user:id,name')
            ->orderByRaw('revoked_at is not null')->orderByDesc('last_seen_at')->get();

        return Inertia::render('Org/Devices', [
            'devices' => $devices->map(fn (Device $device): array => [
                ...$this->devices->summary($device, $request->user()->id, $device->isRevoked() ? 0 : $this->sync->pendingPull($device, $scope)),
                'takes_bookings' => $device->takes_bookings,
            ])->all(),
        ]);
    }

    public function bookings(int $id, Request $request, OrgScope $scope): RedirectResponse
    {
        $validated = $request->validate(['takes_bookings' => ['required', 'boolean']]);
        $device = $this->find($scope, $id);
        $device->update(['takes_bookings' => $validated['takes_bookings']]);
        $this->activity->log($scope->organizationId(), $scope->userId, 'device.bookings', null, ['device' => $device->name, 'takes_bookings' => $device->takes_bookings]);

        return back();
    }

    public function destroy(int $id, OrgScope $scope): RedirectResponse
    {
        $device = $this->find($scope, $id);
        $device->update(['takes_bookings' => false]);
        $this->devices->revoke($device);
        $this->activity->log($scope->organizationId(), $scope->userId, 'device.removed', null, ['device' => $device->name]);

        return back()->with('success', __('desktop::messages.device_removed'));
    }

    private function find(OrgScope $scope, int $id): Device
    {
        return Device::query()->where('organization_id', $scope->organizationId())->whereNull('revoked_at')->findOrFail($id);
    }
}
