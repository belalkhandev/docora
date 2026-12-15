<?php

declare(strict_types=1);

namespace App\Modules\Dashboard\Http\Controllers;

use App\Modules\Appointments\Data\AppointmentFilterData;
use App\Modules\Appointments\Data\AppointmentInputData;
use App\Modules\Appointments\Enums\AppointmentStatus;
use App\Modules\Appointments\Services\AppointmentService;
use App\Modules\Assistants\Enums\AssistantPermission;
use App\Modules\Auth\Enums\UserRole;
use App\Modules\Chambers\Services\ChamberService;
use App\Modules\Doctors\Support\DoctorScope;
use App\Modules\Sms\Services\SmsService;
use App\Support\Http\Paginate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class AppointmentController extends Controller
{
    public function __construct(
        private readonly AppointmentService $appointments,
        private readonly ChamberService $chambers,
        private readonly SmsService $sms,
    ) {}

    public function index(AppointmentFilterData $filters, DoctorScope $scope): Response
    {
        $filters->per_page = 15;
        $page = $this->appointments->paginate($scope, $filters);

        return Inertia::render('Dashboard/Appointments/Index', [
            'appointments' => $page->items(),
            'pagination' => Paginate::meta($page),
            'stats' => $scope->can(AssistantPermission::StatsView) ? $this->appointments->stats($scope) : null,
            'filters' => $filters,
            'chambers' => $this->chambers->listFor($scope),
            'sms' => $this->sms->recentFor($scope),
            'canPrescribe' => request()->user()->role === UserRole::Doctor,
            'canRunQueue' => $scope->can(AssistantPermission::AppointmentsStatus),
        ]);
    }

    public function create(DoctorScope $scope): Response
    {
        return Inertia::render('Dashboard/Appointments/Form', [
            'appointment' => null,
            'chambers' => $this->chambers->listFor($scope),
        ]);
    }

    public function store(AppointmentInputData $data, DoctorScope $scope): RedirectResponse
    {
        $this->appointments->create($scope, $data);

        return redirect()->route('dashboard.appointments.index')->with('success', __('dashboard::messages.appointment_created'));
    }

    public function edit(int $id, DoctorScope $scope): Response
    {
        return Inertia::render('Dashboard/Appointments/Form', [
            'appointment' => $this->appointments->find($scope, $id),
            'chambers' => $this->chambers->listFor($scope),
        ]);
    }

    public function update(int $id, AppointmentInputData $data, DoctorScope $scope): RedirectResponse
    {
        $this->appointments->update($scope, $id, $data);

        return redirect()->route('dashboard.appointments.index', ['view' => 'all'])->with('success', __('dashboard::messages.appointment_updated'));
    }

    public function status(int $id, Request $request, DoctorScope $scope): RedirectResponse
    {
        $validated = $request->validate(['status' => ['required', Rule::enum(AppointmentStatus::class)]]);

        $this->appointments->changeStatus($scope, $id, AppointmentStatus::from($validated['status']));

        return back()->with('success', __('dashboard::messages.appointment_updated'));
    }
}
