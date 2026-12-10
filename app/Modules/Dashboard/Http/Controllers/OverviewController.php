<?php

declare(strict_types=1);

namespace App\Modules\Dashboard\Http\Controllers;

use App\Modules\Appointments\Services\AppointmentService;
use App\Modules\Assistants\Enums\AssistantPermission;
use App\Modules\Auth\Enums\UserRole;
use App\Modules\Catalog\Services\CatalogService;
use App\Modules\Chambers\Services\ChamberService;
use App\Modules\Dashboard\Services\OverviewService;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Doctors\Services\DoctorProfileService;
use App\Modules\Doctors\Support\DoctorScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Inertia\Inertia;
use Inertia\Response;

final class OverviewController extends Controller
{
    public function __invoke(
        Request $request,
        DoctorScope $scope,
        AppointmentService $appointments,
        DoctorProfileService $profiles,
        ChamberService $chambers,
        CatalogService $catalog,
        OverviewService $overview,
    ): Response|RedirectResponse {
        if ($request->user()->role === UserRole::Assistant) {
            return redirect()->route('dashboard.appointments.index');
        }

        return Inertia::render('Dashboard/Overview', [
            'stats' => $scope->can(AssistantPermission::StatsView) ? $appointments->stats($scope) : null,
            'profile' => $profiles->show($profiles->forUser($request->user())),
            'chambers' => $chambers->list($scope->doctorId),
            'specialties' => $catalog->specialties(),
            'overview' => $overview->build($scope, Doctor::query()->findOrFail($scope->doctorId)),
        ]);
    }
}
