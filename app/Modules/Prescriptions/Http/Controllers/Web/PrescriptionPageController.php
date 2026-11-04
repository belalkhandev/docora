<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Http\Controllers\Web;

use App\Modules\Appointments\Data\AppointmentFilterData;
use App\Modules\Appointments\Enums\AppointmentStatus;
use App\Modules\Appointments\Enums\AppointmentView;
use App\Modules\Appointments\Services\AppointmentService;
use App\Modules\Chambers\Services\ChamberService;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Doctors\Support\DoctorScope;
use App\Modules\Prescriptions\Data\RxFilterData;
use App\Modules\Prescriptions\Data\StartInputData;
use App\Modules\Prescriptions\Services\PrescriptionService;
use App\Modules\Prescriptions\Services\RxSettingsService;
use App\Support\Http\Paginate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Inertia\Inertia;
use Inertia\Response;

final class PrescriptionPageController extends Controller
{
    public function __construct(
        private readonly PrescriptionService $prescriptions,
        private readonly RxSettingsService $settings,
        private readonly ChamberService $chambers,
        private readonly AppointmentService $appointments,
    ) {}

    public function index(RxFilterData $filters, DoctorScope $scope): Response
    {
        $filters->per_page = 8;

        return Inertia::render('Dashboard/Prescriptions/Index', [
            'overview' => $this->prescriptions->overview($scope),
            'prescriptions' => Paginate::props($this->prescriptions->list($scope, $filters)),
            'filters' => $filters,
        ]);
    }

    public function write(Request $request, DoctorScope $scope): Response|RedirectResponse
    {
        if ($request->filled('appointment')) {
            $prescription = $this->prescriptions->start($scope, StartInputData::validateAndCreate([
                'appointment_id' => $request->query('appointment'),
            ]));

            return redirect()->route('dashboard.prescriptions.write.show', $prescription->id);
        }

        return $this->writer($scope, null);
    }

    public function edit(int $id, DoctorScope $scope): Response
    {
        return $this->writer($scope, $this->prescriptions->find($scope, $id));
    }

    public function layout(DoctorScope $scope): Response
    {
        return Inertia::render('Dashboard/Prescriptions/Layout', $this->context($scope));
    }

    public function printLayout(DoctorScope $scope): Response
    {
        return Inertia::render('Dashboard/Prescriptions/PrintLayout', $this->context($scope));
    }

    public function presets(DoctorScope $scope): Response
    {
        return Inertia::render('Dashboard/Prescriptions/Presets', $this->context($scope));
    }

    private function writer(DoctorScope $scope, mixed $document): Response
    {
        $written = $this->prescriptions->writtenAppointmentIds($scope);
        $today = $this->appointments->paginate($scope, new AppointmentFilterData(view: AppointmentView::Today, per_page: 100))->items();

        return Inertia::render('Dashboard/Prescriptions/Write', [
            ...$this->context($scope),
            'templates' => $this->prescriptions->templates($scope),
            'appointments' => array_values(array_filter(
                $today,
                fn ($item): bool => $item->status !== AppointmentStatus::Cancelled && ! in_array($item->id, $written, true),
            )),
            'document' => $document,
        ]);
    }

    private function context(DoctorScope $scope): array
    {
        $doctor = Doctor::query()->with('specialty:id,name')->findOrFail($scope->doctorId);

        return [
            'settings' => $this->settings->get($scope),
            'chambers' => $this->chambers->list($scope->doctorId),
            'doctor' => [
                'name' => $doctor->fullName(),
                'degrees' => $doctor->degrees,
                'specialty' => $doctor->specialty->name,
                'registrationNumber' => (string) $doctor->registration_number,
            ],
        ];
    }
}
