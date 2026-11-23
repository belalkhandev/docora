<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Http\Controllers\Api;

use App\Modules\Doctors\Support\DoctorScope;
use App\Modules\Prescriptions\Data\DraftInputData;
use App\Modules\Prescriptions\Data\PatientData;
use App\Modules\Prescriptions\Data\PatientInputData;
use App\Modules\Prescriptions\Data\RxFilterData;
use App\Modules\Prescriptions\Data\StartInputData;
use App\Modules\Prescriptions\Data\TemplateDetailsData;
use App\Modules\Prescriptions\Data\TemplateInputData;
use App\Modules\Prescriptions\Services\CustomSuggestionService;
use App\Modules\Prescriptions\Services\DrugService;
use App\Modules\Prescriptions\Services\PatientService;
use App\Modules\Prescriptions\Services\PrescriptionService;
use App\Modules\Prescriptions\Services\RxSettingsService;
use App\Modules\Prescriptions\Support\RxRules;
use App\Support\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class PrescriptionApiController extends ApiController
{
    public function __construct(
        private readonly PrescriptionService $prescriptions,
        private readonly PatientService $patients,
        private readonly DrugService $drugs,
        private readonly RxSettingsService $settings,
    ) {}

    public function drugs(Request $request, DoctorScope $scope): JsonResponse
    {
        return $this->ok($this->drugs->search($request->query('q'), doctorId: $scope->doctorId));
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

    public function showPatient(int $id, DoctorScope $scope): JsonResponse
    {
        $patient = $this->patients->find($scope, $id);

        return $this->ok([
            'patient' => PatientData::fromModel($patient),
            'prescriptions' => $this->prescriptions->forPatients($scope, $this->patients->sameRecordIds($scope, $patient)),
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

    public function update(int $id, DraftInputData $data, DoctorScope $scope): JsonResponse
    {
        return $this->ok($this->prescriptions->saveDraft($scope, $id, $data));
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
}
