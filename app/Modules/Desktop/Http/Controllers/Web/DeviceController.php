<?php

namespace App\Modules\Desktop\Http\Controllers\Web;

use App\Modules\Desktop\Models\Device;
use App\Modules\Desktop\Services\DeviceService;
use App\Modules\Desktop\Services\SyncService;
use App\Modules\Doctors\Models\Doctor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Inertia\Inertia;
use Inertia\Response;

final class DeviceController extends Controller
{
    public function __construct(
        private readonly SyncService $sync,
        private readonly DeviceService $devices,
    ) {}

    public function index(Request $request): Response
    {
        $devices = Device::query()
            ->where('doctor_id', $this->doctorId($request))
            ->with('user:id,name')
            ->orderByRaw('revoked_at is not null')
            ->orderByDesc('last_seen_at')
            ->get();

        return Inertia::render('Dashboard/Devices/Index', [
            'devices' => $devices->map(fn (Device $device): array => [
                'id' => $device->id,
                'name' => $device->name,
                'code' => $device->code,
                'used_by' => $device->user_id === $request->user()->id ? null : $device->user?->name,
                'platform' => $device->platform,
                'app_version' => $device->app_version,
                'last_seen_at' => $device->last_seen_at?->toIso8601String(),
                'last_pulled_at' => $device->last_pulled_at?->toIso8601String(),
                'last_pushed_at' => $device->last_pushed_at?->toIso8601String(),
                'last_synced_at' => $device->last_synced_at?->toIso8601String(),
                'registered_at' => $device->created_at->toIso8601String(),
                'revoked' => $device->isRevoked(),
                'pending' => $device->pending ?? [],
                'pending_push' => array_sum($device->pending ?? []),
                'failed' => $device->failed_count,
                'pending_pull' => $device->isRevoked() ? 0 : $this->sync->pendingPull($device),
            ])->all(),
        ]);
    }

    public function destroy(int $id, Request $request): RedirectResponse
    {
        $device = Device::query()->where('doctor_id', $this->doctorId($request))->findOrFail($id);

        $this->devices->revoke($device);

        return back()->with('success', __('desktop::messages.device_removed'));
    }

    private function doctorId(Request $request): int
    {
        return (int) Doctor::query()->where('user_id', $request->user()->id)->value('id');
    }
}
