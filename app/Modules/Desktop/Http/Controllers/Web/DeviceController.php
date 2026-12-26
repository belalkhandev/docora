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
            'devices' => $devices->map(fn (Device $device): array => $this->devices->summary($device, $request->user()->id, $this->sync->pendingPull($device)))->all(),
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
