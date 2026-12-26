<?php

namespace App\Modules\Desktop\Http\Middleware;

use App\Modules\Desktop\Models\Device;
use App\Modules\Doctors\Support\DoctorScopeResolver;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final readonly class EnsureDesktopDevice
{
    public function __construct(private DoctorScopeResolver $scopes) {}

    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->user()?->currentAccessToken();

        abort_unless($token && $token->can('desktop'), 403);

        $device = Device::query()->where('token_id', $token->id)->first();

        abort_if($device === null || $device->isRevoked(), 403, __('desktop::messages.device_revoked'));

        abort_if($device->doctor_id !== $this->scopes->resolve($request->user())->doctorId, 403, __('desktop::messages.device_revoked'));

        $request->attributes->set('device', $device);

        return $next($request);
    }
}
