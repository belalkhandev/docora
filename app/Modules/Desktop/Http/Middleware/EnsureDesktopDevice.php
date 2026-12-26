<?php

namespace App\Modules\Desktop\Http\Middleware;

use App\Modules\Desktop\Models\Device;
use App\Modules\Doctors\Support\DoctorScopeResolver;
use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

final readonly class EnsureDesktopDevice
{
    public function __construct(private DoctorScopeResolver $scopes) {}

    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->user()?->currentAccessToken();
        $device = $token instanceof PersonalAccessToken ? $this->ofToken($token) : $this->ofBrowser($request);

        abort_if($device === null || $device->isRevoked(), 403, __('desktop::messages.device_revoked'));

        abort_if($device->doctor_id !== $this->scopes->resolve($request->user())->doctorId, 403, __('desktop::messages.device_revoked'));

        $request->attributes->set('device', $device);

        return $next($request);
    }

    private function ofToken(PersonalAccessToken $token): ?Device
    {
        abort_unless($token->can('desktop'), 403);

        return Device::query()->where('token_id', $token->id)->first();
    }

    private function ofBrowser(Request $request): ?Device
    {
        $uid = $request->headers->get(Device::HEADER);

        abort_if($uid === null || ! $request->hasSession(), 403);

        $device = Device::query()->ofBrowser($request->user(), $uid)->first();
        $sessionId = $request->session()->getId();

        // Signing in again gives a new session. Removing the device must end that one.
        if ($device !== null && $device->session_id !== $sessionId) {
            $device->update(['session_id' => $sessionId]);
        }

        return $device;
    }
}
