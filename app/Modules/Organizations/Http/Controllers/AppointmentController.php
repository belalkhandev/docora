<?php

namespace App\Modules\Organizations\Http\Controllers;

use App\Modules\Appointments\Data\AppointmentFilterData;
use App\Modules\Appointments\Data\AppointmentInputData;
use App\Modules\Appointments\Enums\AppointmentStatus;
use App\Modules\Appointments\Services\AppointmentService;
use App\Modules\Chambers\Data\ChamberData;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Organizations\Enums\OrgPermission;
use App\Modules\Organizations\Models\PatientBill;
use App\Modules\Organizations\Services\ManagedChambers;
use App\Modules\Organizations\Services\OrgActivityLogger;
use App\Modules\Organizations\Services\PatientBillService;
use App\Modules\Organizations\Support\OrgScope;
use App\Support\Http\Paginate;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class AppointmentController extends Controller
{
    public function __construct(
        private readonly ManagedChambers $chambers,
        private readonly AppointmentService $appointments,
        private readonly OrgActivityLogger $activity,
        private readonly PatientBillService $bills,
    ) {}

    public function index(AppointmentFilterData $filters, OrgScope $scope): Response
    {
        $filters->per_page = 15;
        $chambers = $this->chambers->forOrganization($scope);
        $page = $this->appointments->paginateInChambers($chambers->modelKeys(), $filters);

        return Inertia::render('Org/Appointments/Index', [
            'appointments' => $page->items(),
            'pagination' => Paginate::meta($page),
            'stats' => $this->appointments->statsInChambers($chambers->modelKeys()),
            'filters' => $filters,
            'doctors' => $this->doctors($chambers),
            'bills' => $scope->can(OrgPermission::BillsManage)
                ? $this->bills->forAppointments($scope->organizationId(), array_column($page->items(), 'id'))->map(fn (PatientBill $bill): array => ['id' => $bill->id, 'appointment_id' => $bill->appointment_id, 'due' => $bill->due()])->values()->all()
                : null,
            'canBook' => $scope->can(OrgPermission::AppointmentsManage),
            'canChangeStatus' => $scope->can(OrgPermission::AppointmentsStatus),
        ]);
    }

    public function store(AppointmentInputData $data, OrgScope $scope): RedirectResponse
    {
        $appointment = $this->appointments->create($this->chambers->scopeForChamber($scope, $data->chamber_id), $data);
        $this->log($scope, 'appointment.booked', $appointment->id, $appointment->reference);

        return redirect()->route('org.appointments.index')->with('success', __('organizations::messages.appointment_added'));
    }

    public function edit(int $id, OrgScope $scope): Response
    {
        $doctor = $this->chambers->scopeForAppointment($scope, $id);

        return Inertia::render('Org/Appointments/Edit', [
            'appointment' => $this->appointments->find($doctor, $id),
            'chambers' => $this->chambers->forOrganization($scope)->where('doctor_id', $doctor->doctorId)->map(ChamberData::fromModel(...))->values()->all(),
        ]);
    }

    public function update(int $id, AppointmentInputData $data, OrgScope $scope): RedirectResponse
    {
        $appointment = $this->appointments->update($this->chambers->scopeForAppointment($scope, $id), $id, $data);
        $this->log($scope, 'appointment.updated', $id, $appointment->reference);

        return redirect()->route('org.appointments.index', ['view' => 'all'])->with('success', __('organizations::messages.appointment_updated'));
    }

    public function status(int $id, Request $request, OrgScope $scope): RedirectResponse
    {
        $validated = $request->validate(['status' => ['required', Rule::enum(AppointmentStatus::class)]]);

        $appointment = $this->appointments->changeStatus($this->chambers->scopeForAppointment($scope, $id), $id, AppointmentStatus::from($validated['status']));
        $this->log($scope, 'appointment.status', $id, $appointment->reference, ['status' => $validated['status']]);

        return back()->with('success', __('organizations::messages.appointment_updated'));
    }

    /**
     * @param  Collection<int, Chamber>  $chambers
     * @return list<array{id: int, name: string, chambers: list<ChamberData>}>
     */
    private function doctors(Collection $chambers): array
    {
        return $chambers->groupBy('doctor_id')->map(fn (Collection $group): array => [
            'id' => $group->first()->doctor_id,
            'name' => $group->first()->doctor->fullName(),
            'chambers' => $group->map(ChamberData::fromModel(...))->values()->all(),
        ])->values()->all();
    }

    /** @param  array<string, mixed>  $extra */
    private function log(OrgScope $scope, string $action, int $id, string $reference, array $extra = []): void
    {
        $this->activity->log($scope->organizationId(), $scope->userId, $action, null, ['appointment_id' => $id, 'reference' => $reference, ...$extra]);
    }
}
