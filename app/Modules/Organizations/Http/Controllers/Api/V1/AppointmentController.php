<?php

namespace App\Modules\Organizations\Http\Controllers\Api\V1;

use App\Modules\Appointments\Data\AppointmentData;
use App\Modules\Appointments\Data\AppointmentFilterData;
use App\Modules\Appointments\Data\AppointmentInputData;
use App\Modules\Appointments\Enums\AppointmentStatus;
use App\Modules\Appointments\Services\AppointmentService;
use App\Modules\Appointments\Services\QueueService;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Organizations\Enums\OrgPermission;
use App\Modules\Organizations\Services\ManagedChambers;
use App\Modules\Organizations\Services\OrgAppointmentDesk;
use App\Modules\Organizations\Services\PatientBillService;
use App\Modules\Organizations\Services\WaitingRoomScreen;
use App\Modules\Organizations\Support\OrgScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class AppointmentController extends OrgApiController
{
    public function __construct(
        private readonly ManagedChambers $chambers,
        private readonly AppointmentService $appointments,
        private readonly OrgAppointmentDesk $desk,
        private readonly PatientBillService $bills,
        private readonly QueueService $queue,
        private readonly WaitingRoomScreen $screen,
    ) {}

    /** Every chamber the organization runs, with its live serials. */
    public function today(OrgScope $scope): JsonResponse
    {
        $chambers = $this->chambers->forOrganization($scope)->where('is_active', true);
        $occupied = $this->queue->occupied($chambers->pluck('id')->all());

        return $this->ok([
            'date' => now()->toDateString(),
            'screen_url' => $scope->mayUse(OrgPermission::AppointmentsStatus) ? $this->screen->url($scope->organization) : null,
            'chambers' => $chambers->map(fn (Chamber $chamber): array => [
                'id' => $chamber->id,
                'name' => $chamber->name,
                'doctor_name' => $chamber->doctor->fullName(),
                ...$this->queue->state($chamber),
                'in_room' => in_array($chamber->id, $occupied, true),
            ])->values()->all(),
        ]);
    }

    public function index(AppointmentFilterData $filters, OrgScope $scope): JsonResponse
    {
        $page = $this->appointments->paginateInChambers($this->chambers->ids($scope), $filters);
        $bills = $scope->mayUse(OrgPermission::BillsManage)
            ? $this->bills->forAppointments($scope->organizationId(), array_column($page->items(), 'id'))->keyBy('appointment_id')
            : collect();

        return $this->paginated($page->through(function (AppointmentData $appointment) use ($bills): array {
            $bill = $bills->get($appointment->id);

            return [...$appointment->toArray(), 'bill' => $bill === null ? null : ['id' => $bill->id, 'due' => $bill->due()]];
        }));
    }

    public function store(AppointmentInputData $data, OrgScope $scope): JsonResponse
    {
        return $this->created($this->named($this->desk->book($scope, $data)));
    }

    public function status(int $id, Request $request, OrgScope $scope): JsonResponse
    {
        $validated = $request->validate(['status' => ['required', Rule::enum(AppointmentStatus::class)]]);

        return $this->ok($this->named($this->desk->changeStatus($scope, $id, AppointmentStatus::from($validated['status']))));
    }

    /**
     * A clinic has many doctors, so every answer says whose appointment it is.
     *
     * @return array<string, mixed>
     */
    private function named(AppointmentData $appointment): array
    {
        return [...$appointment->toArray(), 'doctor_name' => Doctor::query()->findOrFail($appointment->doctor_id)->fullName()];
    }
}
