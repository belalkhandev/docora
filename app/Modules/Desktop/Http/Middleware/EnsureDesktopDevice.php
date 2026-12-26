<?php

namespace App\Modules\Desktop\Http\Middleware;

use App\Modules\Desktop\Models\Device;
use App\Modules\Doctors\Support\DoctorScopeResolver;
use App\Modules\Organizations\Support\OrgScope;
use App\Modules\Organizations\Support\OrgScopeResolver;
use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

final readonly class EnsureDesktopDevice
{
    public function __construct(private DoctorScopeResolver $scopes, private OrgScopeResolver $organizations) {}

    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->user()?->currentAccessToken();
        $device = $token instanceof PersonalAccessToken ? $this->ofToken($token) : $this->ofBrowser($request);

        abort_if($device === null || $device->isRevoked(), 403, __('desktop::messages.device_revoked'));

        if ($device->organization_id !== null) {
            $this->useOrganization($request, $device->organization_id);
        } else {
            abort_if($device->doctor_id !== $this->scopes->resolve($request->user())->doctorId, 403, __('desktop::messages.device_revoked'));
        }

        $request->attributes->set('device', $device);

        return $next($request);
    }

    /** The one the device was set up for, although the person may be looking at another of their organizations now. */
    private function useOrganization(Request $request, int $organizationId): void
    {
        $scope = $this->organizations->inOrganization($request->user(), $organizationId);

        abort_if($scope === null, 403, __('desktop::messages.device_revoked'));
        abort_if($scope->organization->isSuspended(), 403, __('organizations::messages.suspended'));

        app()->instance(OrgScope::class, $scope);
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
