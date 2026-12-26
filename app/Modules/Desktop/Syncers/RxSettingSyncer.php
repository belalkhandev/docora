<?php

namespace App\Modules\Desktop\Syncers;

use App\Modules\Assistants\Enums\AssistantPermission;
use App\Modules\Desktop\Enums\SyncType;
use App\Modules\Doctors\Support\DoctorScope;
use App\Modules\Prescriptions\Models\RxSetting;
use App\Modules\Prescriptions\Services\RxSettingsService;
use App\Modules\Prescriptions\Support\RxRules;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Validator;

final class RxSettingSyncer extends BaseSyncer
{
    public function type(): SyncType
    {
        return SyncType::RxSetting;
    }

    public function find(int $doctorId, string $uuid): ?Model
    {
        return RxSetting::query()->where('doctor_id', $doctorId)->lockForUpdate()->first();
    }

    public function visible(DoctorScope $scope): Builder
    {
        return $this->ownedIf($scope, AssistantPermission::PrescriptionsDraft, AssistantPermission::PrescriptionsView);
    }

    public function export(Model $model): array
    {
        return $this->envelope($model, $model->only(['layout', 'print', 'presets']));
    }

    public function rules(array $data): array
    {
        return [
            'layout' => ['required', 'array'],
            'print' => ['required', 'array'],
            'presets' => ['required', 'array'],
        ];
    }

    public function store(DoctorScope $scope, ?Model $existing, string $uuid, array $data, CarbonImmutable $madeAt): Model
    {
        $this->doctorOnly($scope);

        return app(RxSettingsService::class)->saveAll($scope, [
            'layout' => RxRules::validateLayout($data['layout']),
            'print' => Validator::make($data['print'], RxRules::print())->validate(),
            'presets' => Validator::make($data['presets'], RxRules::presets())->validate(),
        ]);
    }
}
