<?php

namespace App\Modules\Prescriptions\Http\Controllers\Web;

use App\Modules\Appointments\Data\AppointmentFilterData;
use App\Modules\Appointments\Enums\AppointmentStatus;
use App\Modules\Appointments\Enums\AppointmentView;
use App\Modules\Appointments\Services\AppointmentService;
use App\Modules\Chambers\Data\ChamberData;
use App\Modules\Chambers\Services\ChamberService;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Doctors\Services\DoctorSignature;
use App\Modules\Doctors\Support\DoctorScope;
use App\Modules\Organizations\Services\OrganizationDirectory;
use App\Modules\Prescriptions\Data\PatientData;
use App\Modules\Prescriptions\Data\PatientFilterData;
use App\Modules\Prescriptions\Data\PrescriptionData;
use App\Modules\Prescriptions\Data\RxFilterData;
use App\Modules\Prescriptions\Data\StartInputData;
use App\Modules\Prescriptions\Enums\RxStatus;
use App\Modules\Prescriptions\Services\ExamFindingOptions;
use App\Modules\Prescriptions\Services\PatientService;
use App\Modules\Prescriptions\Services\PatientVitalService;
use App\Modules\Prescriptions\Services\PrescriptionService;
use App\Modules\Prescriptions\Services\RxSettingsService;
use App\Modules\Prescriptions\Services\SpecialtyPacks;
use App\Support\Http\Paginate;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Inertia\Inertia;
use Inertia\Response;

final class PrescriptionPageController extends Controller
{
    private const DRAFT_KEY = 'rx.draft';

    public function __construct(
        private readonly PrescriptionService $prescriptions,
        private readonly RxSettingsService $settings,
        private readonly ChamberService $chambers,
        private readonly AppointmentService $appointments,
        private readonly PatientService $patients,
        private readonly PatientVitalService $vitals,
        private readonly SpecialtyPacks $packs,
        private readonly ExamFindingOptions $findings,
    ) {}

    public function index(RxFilterData $filters, DoctorScope $scope): Response
    {
        $filters->per_page = 15;

        return Inertia::render('Dashboard/Prescriptions/Index', [
            'overview' => $this->prescriptions->overview($scope),
            'prescriptions' => Paginate::props($this->prescriptions->list($scope, $filters)),
            'chambers' => $this->chambers->listFor($scope),
            'filters' => $filters,
        ]);
    }

    public function find(Request $request, DoctorScope $scope): RedirectResponse
    {
        $code = trim((string) $request->validate(['code' => ['required', 'string', 'max:200']])['code']);
        $id = $this->prescriptions->idForCode($scope, $code);

        return $id === null
            ? redirect()->route('dashboard.prescriptions.index', [...$request->only(['chamber', 'status', 'from', 'to']), 'search' => mb_substr($code, 0, 100)])
            : redirect()->route('dashboard.prescriptions.write.show', $id);
    }

    public function write(Request $request, DoctorScope $scope): Response|RedirectResponse
    {
        if ($request->filled('appointment')) {
            $prescription = $this->prescriptions->start($scope, StartInputData::validateAndCreate([
                'appointment_id' => $request->query('appointment'),
            ]));
            $request->session()->put(self::DRAFT_KEY, $prescription->id);

            return redirect()->route('dashboard.prescriptions.write');
        }

        if ($request->boolean('new')) {
            $request->session()->forget(self::DRAFT_KEY);

            return redirect()->route('dashboard.prescriptions.write');
        }

        return $this->writer($scope, $this->current($request, $scope));
    }

    public function edit(int $id, Request $request, DoctorScope $scope): RedirectResponse
    {
        $this->prescriptions->find($scope, $id);
        $request->session()->put(self::DRAFT_KEY, $id);

        return redirect()->route('dashboard.prescriptions.write');
    }

    /**
     * One prescription with everything needed to read, print or save it as a PDF outside the writer.
     */
    public function pad(int $id, DoctorScope $scope): JsonResponse
    {
        $document = $this->prescriptions->find($scope, $id);
        $context = $this->context($scope, $document);

        return response()->json(['data' => [
            'document' => $document,
            'settings' => $context['settings'],
            'chambers' => $context['chambers'],
            'doctor' => $context['doctor'],
        ]]);
    }

    public function templates(Request $request, DoctorScope $scope): Response
    {
        $current = $this->current($request, $scope);
        $writing = $current?->status === RxStatus::Draft ? $current : null;

        return Inertia::render('Dashboard/Prescriptions/Templates', [
            ...$this->context($scope),
            'templates' => $this->prescriptions->templates($scope),
            'writing' => $writing === null ? null : [
                'id' => $writing->id,
                'patient' => $writing->patient->name,
            ],
        ]);
    }

    public function patients(PatientFilterData $filters, DoctorScope $scope): Response
    {
        return Inertia::render('Dashboard/Prescriptions/Patients', [
            'patients' => Paginate::props($this->patients->list($scope, $filters)),
            'filters' => $filters,
        ]);
    }

    public function patient(int $id, DoctorScope $scope): Response
    {
        $patient = $this->patients->find($scope, $id);
        $family = $this->patients->family($scope, $patient);
        $ids = [$patient->id, ...array_column($family, 'id')];
        $isMain = $patient->parent_id === null;

        return Inertia::render('Dashboard/Prescriptions/PatientShow', [
            'patient' => PatientData::fromModel($patient),
            'parent' => $this->patients->parentOf($scope, $patient),
            'prescriptions' => $this->prescriptions->forPatients($scope, $ids),
            'appointments' => $this->appointments->forPhone($scope, $patient->phone, $isMain ? null : $patient->name, $this->prescriptions->appointmentIdsOf($scope, $ids)),
            'vitals' => $this->vitals->history($scope, $patient->id),
            'chambers' => $this->chambers->listFor($scope),
            'family' => $family,
            'isMain' => $isMain,
        ]);
    }

    public function newTemplate(DoctorScope $scope): Response
    {
        return Inertia::render('Dashboard/Prescriptions/Write', [
            ...$this->context($scope),
            'templates' => $this->prescriptions->templates($scope),
            'appointments' => [],
            'document' => null,
            'templateMode' => true,
        ]);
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

    private function current(Request $request, DoctorScope $scope): ?PrescriptionData
    {
        $id = $request->session()->get(self::DRAFT_KEY);

        if ($id === null) {
            return null;
        }

        try {
            return $this->prescriptions->find($scope, (int) $id);
        } catch (ModelNotFoundException) {
            $request->session()->forget(self::DRAFT_KEY);

            return null;
        }
    }

    private function writer(DoctorScope $scope, ?PrescriptionData $document): Response
    {
        $written = $this->prescriptions->writtenAppointmentIds($scope);
        $today = $this->appointments->paginate($scope, new AppointmentFilterData(view: AppointmentView::Today, per_page: 100))->items();

        return Inertia::render('Dashboard/Prescriptions/Write', [
            ...$this->context($scope, $document),
            'templates' => $this->prescriptions->templates($scope),
            'appointments' => array_values(array_filter(
                $today,
                fn ($item): bool => $item->status !== AppointmentStatus::Cancelled
                    && ($item->id === $document?->appointment_id || ! in_array($item->id, $written, true)),
            )),
            'document' => $document,
        ]);
    }

    /**
     * Chambers plus the organization letterhead the doctor chose for each, so every pad prints the right header.
     *
     * @param  list<ChamberData>  $chambers
     * @return list<array<string, mixed>>
     */
    private function withLetterheads(int $doctorId, array $chambers): array
    {
        $letterheads = app(OrganizationDirectory::class)->letterheadsFor($doctorId);

        return array_map(fn (ChamberData $chamber): array => [...$chamber->toArray(), 'letterhead' => $letterheads[$chamber->id] ?? null], $chambers);
    }

    private function context(DoctorScope $scope, ?PrescriptionData $document = null): array
    {
        $doctor = Doctor::query()->with('specialties:id,name')->findOrFail($scope->doctorId);

        return [
            'settings' => $this->settings->get($scope),
            'packs' => $packs = $this->packs->for($scope->doctorId),
            'findings' => in_array('gynecology', $packs, true) ? $this->findings->for($scope->doctorId) : (object) [],
            'chambers' => $this->withLetterheads($scope->doctorId, $this->chambers->list($scope->doctorId)),
            'doctor' => [
                'name' => $doctor->fullName(),
                'degrees' => $doctor->degrees,
                'specialty' => $doctor->specialtyNames(),
                'registrationNumber' => (string) $doctor->registration_number,
                'signature' => $scope->isAssistant() && $document?->status !== RxStatus::Finalized ? null : app(DoctorSignature::class)->dataUri($doctor),
            ],
        ];
    }
}
