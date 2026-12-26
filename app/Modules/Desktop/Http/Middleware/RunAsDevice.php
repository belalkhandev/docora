<?php

namespace App\Modules\Desktop\Http\Middleware;

use App\Modules\Desktop\Models\Device;
use App\Modules\Desktop\Support\SyncContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A browser that keeps data for offline use names itself on what it saves on the website, so its own change does not
 * come back to it as somebody else's.
 */
final readonly class RunAsDevice
{
    public function __construct(private SyncContext $context) {}

    public function handle(Request $request, Closure $next): Response
    {
        $uid = $request->headers->get(Device::HEADER);

        if ($uid === null || $request->user() === null) {
            return $next($request);
        }

        $device = Device::query()->ofBrowser($request->user(), $uid)->first();

        return $device === null ? $next($request) : $this->context->within($device->id, fn (): Response => $next($request));
    }
}
