<?php

namespace App\Modules\Desktop\Syncers;

use App\Modules\Assistants\Enums\AssistantPermission;
use App\Modules\Desktop\Enums\SyncType;
use App\Modules\Doctors\Support\DoctorScope;
use App\Modules\Prescriptions\Enums\AgeBand;
use App\Modules\Prescriptions\Services\DosageSuggestionService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** The dose a doctor saved for a medicine. */
final class DosageDefaultSyncer extends BaseSyncer
{
    public function type(): SyncType
    {
        return SyncType::DosageDefault;
    }

    public function visible(DoctorScope $scope): Builder
    {
        return $this->ownedIf($scope, AssistantPermission::PrescriptionsDraft);
    }

    public function export(Model $model): array
    {
        return $this->envelope($model, $model->only(['match_key', 'age_band', 'medicine_name', 'steps']));
    }

    public function rules(array $data): array
    {
        return [
            'medicine_name' => ['required', 'string', 'max:300'],
            'age_band' => ['required', Rule::enum(AgeBand::class)],
            'steps' => ['required', 'array', 'min:1', 'max:10'],
            'steps.*.frequency' => ['nullable', 'string', 'max:300'],
            'steps.*.instruction' => ['nullable', 'string', 'max:300'],
            'steps.*.duration' => ['nullable', 'string', 'max:60'],
        ];
    }

    public function store(DoctorScope $scope, ?Model $existing, string $uuid, array $data, CarbonImmutable $madeAt): Model
    {
        $this->doctorOnly($scope);

        $dosages = app(DosageSuggestionService::class);

        if ($dosages->cleanSteps($data['steps']) === []) {
            throw ValidationException::withMessages(['steps' => __('prescriptions::messages.empty_dose')]);
        }

        return $dosages->saveFor($scope->doctorId, $data['medicine_name'], $data['steps'], AgeBand::from($data['age_band']), $existing === null ? $uuid : null);
    }

    public function deletable(): bool
    {
        return true;
    }
}
