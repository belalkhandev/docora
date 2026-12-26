<?php

namespace App\Modules\Prescriptions\Http\Controllers\Api;

use App\Modules\Appointments\Services\AppointmentService;
use App\Modules\Assistants\Enums\AssistantPermission;
use App\Modules\Doctors\Support\DoctorScope;
use App\Modules\Prescriptions\Data\DraftInputData;
use App\Modules\Prescriptions\Data\PatientData;
use App\Modules\Prescriptions\Data\PatientFilterData;
use App\Modules\Prescriptions\Data\PatientInputData;
use App\Modules\Prescriptions\Data\RxFilterData;
use App\Modules\Prescriptions\Data\StartInputData;
use App\Modules\Prescriptions\Data\TemplateDetailsData;
use App\Modules\Prescriptions\Data\TemplateInputData;
use App\Modules\Prescriptions\Data\VitalsInputData;
use App\Modules\Prescriptions\Services\CustomSuggestionService;
use App\Modules\Prescriptions\Services\DosageSuggestionService;
use App\Modules\Prescriptions\Services\DrugService;
use App\Modules\Prescriptions\Services\ExamFindingOptions;
use App\Modules\Prescriptions\Services\PatientService;
use App\Modules\Prescriptions\Services\PatientVitalService;
use App\Modules\Prescriptions\Services\PrescriptionPadService;
use App\Modules\Prescriptions\Services\PrescriptionService;
use App\Modules\Prescriptions\Services\RxSettingsService;
use App\Modules\Prescriptions\Services\SpecialtyPacks;
use App\Modules\Prescriptions\Support\RxRules;
use App\Support\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

final class PrescriptionApiController extends ApiController
{
    public function __construct(
        private readonly PrescriptionService $prescriptions,
        private readonly PatientService $patients,
        private readonly PatientVitalService $vitals,
        private readonly DrugService $drugs,
        private readonly RxSettingsService $settings,
    ) {}

    public function drugs(Request $request, DoctorScope $scope): JsonResponse
    {
        return $this->ok($this->drugs->search($request->query('q'), doctorId: $scope->doctorId, age: $this->age($request)));
    }

    public function alternatives(Request $request, DoctorScope $scope): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:300'],
            'q' => ['nullable', 'string', 'max:60'],
            'page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'age' => ['nullable', 'integer', 'min:0', 'max:150'],
        ]);

        return $this->ok($this->drugs->alternatives($scope->doctorId, $validated['name'], $validated['q'] ?? null, (int) ($validated['page'] ?? 1), $this->age($request)));
    }

    public function dosage(Request $request, DoctorScope $scope, DosageSuggestionService $dosages): JsonResponse
    {
        $validated = $request->validate(['name' => ['required', 'string', 'max:300'], 'age' => ['nullable', 'integer', 'min:0', 'max:150']]);

        return $this->ok(['suggestions' => $dosages->forName($scope->doctorId, $validated['name'], $this->age($request))]);
    }

    public function saveDosageDefault(Request $request, DoctorScope $scope, DosageSuggestionService $dosages): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:300'],
            'age' => ['nullable', 'integer', 'min:0', 'max:150'],
            'steps' => ['required', 'array', 'min:1', 'max:10'],
            'steps.*.frequency' => ['nullable', 'string', 'max:300'],
            'steps.*.instruction' => ['nullable', 'string', 'max:300'],
            'steps.*.duration' => ['nullable', 'string', 'max:60'],
        ]);

        if ($dosages->cleanSteps($validated['steps']) === []) {
            throw ValidationException::withMessages(['steps' => __('prescriptions::messages.empty_dose')]);
        }

        $default = $dosages->saveDefault($scope->doctorId, $validated['name'], $validated['steps'], $this->age($request));

        return $this->ok(['id' => $default->id, 'steps' => $default->steps]);
    }

    public function destroyDosageDefault(int $id, DoctorScope $scope, DosageSuggestionService $dosages): Response
    {
        $dosages->deleteDefault($scope->doctorId, $id);

        return $this->noContent();
    }

    private function age(Request $request): ?int
    {
        $age = $request->input('age');

        return is_numeric($age) ? max(0, (int) $age) : null;
    }

    public function terms(Request $request, DoctorScope $scope): JsonResponse
    {
        $validated = $request->validate(['type' => ['required', 'in:complaint,diagnosis,investigation,advice,examination,observation,instruction,dose'], 'q' => ['nullable', 'string', 'max:80']]);

        return $this->ok($this->drugs->terms($validated['type'], $validated['q'] ?? null, $scope->doctorId));
    }

    public function generic(Request $request): JsonResponse
    {
        return $this->ok($this->drugs->generic((string) $request->query('name')));
    }

    public function safety(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'medicines' => ['present', 'array', 'max:40'],
            'medicines.*.name' => ['nullable', 'string', 'max:150'],
            'medicines.*.generic' => ['nullable', 'string', 'max:150'],
            'allergies' => ['present', 'array', 'max:30'],
            'allergies.*.text' => ['nullable', 'string', 'max:200'],
        ]);

        return $this->ok($this->drugs->allergyAlerts($validated['medicines'], $validated['allergies']));
    }

    public function patients(Request $request, DoctorScope $scope): JsonResponse
    {
        return $this->ok($this->patients->search($scope, $request->query('q')));
    }

    public function patientList(PatientFilterData $filters, DoctorScope $scope): JsonResponse
    {
        abort_if($filters->follow_up_due && ! $scope->can(AssistantPermission::PrescriptionsView), 403);

        $page = $this->patients->list($scope, $filters);

        return $this->paginated($scope->can(AssistantPermission::PrescriptionsView)
            ? $page
            : $page->through(fn (array $patient): array => [...$patient, 'visits' => null, 'last_visit' => null]));
    }

    public function showPatient(int $id, DoctorScope $scope, AppointmentService $appointments): JsonResponse
    {
        $patient = $this->patients->find($scope, $id);

        return $this->ok([
            'patient' => PatientData::fromModel($patient),
            'prescriptions' => $this->prescriptions->forPatients($scope, $this->patients->sameRecordIds($scope, $patient)),
            'appointments' => $appointments->forPatientRecord($scope, $patient->phone, $patient->name),
            'vitals' => $scope->can(AssistantPermission::PatientsManage, AssistantPermission::PrescriptionsView) ? $this->vitals->history($scope, $patient->id) : [],
            'family' => $this->patients->family($scope, $patient),
            'parent' => $this->patients->parentOf($scope, $patient),
        ]);
    }

    public function storePatient(PatientInputData $data, DoctorScope $scope): JsonResponse
    {
        return $this->created(PatientData::fromModel($this->patients->create($scope, $data)));
    }

    public function updatePatient(int $id, PatientInputData $data, DoctorScope $scope): JsonResponse
    {
        return $this->ok(PatientData::fromModel($this->patients->update($scope, $id, $data)));
    }

    public function destroyPatient(int $id, DoctorScope $scope): Response
    {
        $this->patients->delete($scope, $id);

        return $this->noContent();
    }

    public function storeVitals(int $id, VitalsInputData $data, DoctorScope $scope): JsonResponse
    {
        return $this->created($this->vitals->record($scope, $id, $data));
    }

    public function destroyVitals(int $id, int $vital, DoctorScope $scope): Response
    {
        $this->vitals->delete($scope, $id, $vital);

        return $this->noContent();
    }

    public function templates(DoctorScope $scope): JsonResponse
    {
        return $this->ok($this->prescriptions->templates($scope));
    }

    public function storeTemplate(TemplateInputData $data, DoctorScope $scope): JsonResponse
    {
        return $this->created($this->prescriptions->createTemplate($scope, $data->name, $data->group, $data->content));
    }

    public function updateTemplate(int $id, TemplateDetailsData $data, DoctorScope $scope): JsonResponse
    {
        return $this->ok($this->prescriptions->updateTemplate($scope, $id, $data->name, $data->group));
    }

    public function destroyTemplate(int $id, DoctorScope $scope): Response
    {
        $this->prescriptions->deleteTemplate($scope, $id);

        return $this->noContent();
    }

    public function settings(DoctorScope $scope): JsonResponse
    {
        return $this->ok($this->settings->get($scope));
    }

    public function specialty(DoctorScope $scope, SpecialtyPacks $packs, ExamFindingOptions $findings): JsonResponse
    {
        $enabled = $packs->for($scope->doctorId);

        return $this->ok([
            'packs' => $enabled,
            'findings' => in_array('gynecology', $enabled, true) ? $findings->for($scope->doctorId) : (object) [],
        ]);
    }

    public function blankPad(DoctorScope $scope, PrescriptionPadService $pads): JsonResponse
    {
        return $this->ok($pads->blank($scope));
    }

    public function saveSettings(Request $request, DoctorScope $scope, string $part): JsonResponse
    {
        $validated = match ($part) {
            'layout' => RxRules::validateLayout($request->all()),
            'print' => $request->validate(RxRules::print()),
            default => $request->validate(RxRules::presets()),
        };

        return $this->ok($this->settings->save($scope, $part, $validated));
    }

    public function customSuggestions(Request $request, DoctorScope $scope, CustomSuggestionService $suggestions): JsonResponse
    {
        $validated = $request->validate([
            'section' => ['required', 'string', 'regex:'.RxRules::CUSTOM_KEY_PATTERN],
            'q' => ['nullable', 'string', 'max:200'],
        ]);

        return $this->ok($suggestions->suggest($scope, $validated['section'], $validated['q'] ?? null));
    }

    public function index(RxFilterData $filters, DoctorScope $scope): JsonResponse
    {
        return $this->paginated($this->prescriptions->list($scope, $filters));
    }

    public function overview(DoctorScope $scope): JsonResponse
    {
        return $this->ok($this->prescriptions->overview($scope));
    }

    public function written(DoctorScope $scope): JsonResponse
    {
        return $this->ok($this->prescriptions->writtenAppointmentIds($scope));
    }

    public function start(StartInputData $data, DoctorScope $scope): JsonResponse
    {
        return $this->created($this->prescriptions->start($scope, $data));
    }

    public function show(int $id, DoctorScope $scope): JsonResponse
    {
        return $this->ok($this->prescriptions->find($scope, $id));
    }

    public function pad(int $id, DoctorScope $scope, PrescriptionPadService $pads): JsonResponse
    {
        return $this->ok($pads->for($scope, $id));
    }

    public function update(int $id, DraftInputData $data, DoctorScope $scope): JsonResponse
    {
        return $this->ok($this->prescriptions->saveDraft($scope, $id, $data));
    }

    public function submit(int $id, DoctorScope $scope): JsonResponse
    {
        return $this->ok($this->prescriptions->submit($scope, $id));
    }

    public function finalize(int $id, DoctorScope $scope): JsonResponse
    {
        return $this->ok($this->prescriptions->finalize($scope, $id));
    }

    public function followUp(int $id, DoctorScope $scope): JsonResponse
    {
        return $this->created($this->prescriptions->followUp($scope, $id));
    }

    public function amend(int $id, Request $request, DoctorScope $scope): JsonResponse
    {
        $reason = $request->validate(['reason' => ['required', 'string', 'max:255']])['reason'];

        return $this->created($this->prescriptions->amend($scope, $id, $reason));
    }

    public function void(int $id, Request $request, DoctorScope $scope): JsonResponse
    {
        $reason = $request->validate(['reason' => ['required', 'string', 'max:255']])['reason'];

        return $this->ok($this->prescriptions->void($scope, $id, $reason));
    }

    public function destroy(int $id, DoctorScope $scope): Response
    {
        $this->prescriptions->delete($scope, $id);

        return $this->noContent();
    }
}
