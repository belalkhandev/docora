<?php

declare(strict_types=1);

namespace App\Modules\Dashboard\Http\Controllers;

use App\Modules\Appointments\Data\AppointmentFilterData;
use App\Modules\Appointments\Enums\AppointmentView;
use App\Modules\Appointments\Services\AppointmentService;
use App\Modules\Auth\Enums\UserRole;
use App\Modules\Catalog\Services\CatalogService;
use App\Modules\Chambers\Services\ChamberService;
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
    ): Response|RedirectResponse {
        if ($request->user()->role === UserRole::Assistant) {
            return redirect()->route('dashboard.appointments.index');
        }

        $today = $appointments->paginate($scope, new AppointmentFilterData(view: AppointmentView::Today, per_page: 100));

        return Inertia::render('Dashboard/Overview', [
            'stats' => $appointments->stats($scope),
            'today' => $today->items(),
            'profile' => $profiles->show($profiles->forUser($request->user())),
            'chambers' => $chambers->list($scope->doctorId),
            'specialties' => $catalog->specialties(),
        ]);
    }
}
