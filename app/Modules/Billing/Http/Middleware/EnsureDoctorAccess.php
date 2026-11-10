<?php

declare(strict_types=1);

namespace App\Modules\Billing\Http\Middleware;

use App\Modules\Billing\Enums\Feature;
use App\Modules\Billing\Enums\Stage;
use App\Modules\Billing\Services\DoctorAccess;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Doctors\Support\DoctorScopeResolver;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final readonly class EnsureDoctorAccess
{
    public function __construct(private DoctorAccess $access, private DoctorScopeResolver $scopes) {}

    public function handle(Request $request, Closure $next, ?string $feature = null): Response
    {
        $doctor = Doctor::query()->find($this->scopes->resolve($request->user())->doctorId);

        abort_if($doctor === null, 403);

        $stage = $this->access->stage($doctor);

        if ($stage !== Stage::Active) {
            return $this->deny($request, $stage === Stage::Profile ? route('dashboard.profile.edit') : route('dashboard.billing.index'), 'onboarding_required');
        }

        if ($feature !== null && ! $this->access->has($doctor, Feature::from($feature))) {
            return $this->deny($request, route('dashboard.billing.index'), 'subscription_required');
        }

        return $next($request);
    }

    private function deny(Request $request, string $url, string $code): Response
    {
        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json(['message' => $code, 'code' => $code], 403);
        }

        return redirect()->to($url);
    }
}
