<?php

namespace App\Modules\Desktop\Syncers;

use App\Modules\Assistants\Enums\AssistantPermission;
use App\Modules\Desktop\Enums\SyncType;
use App\Modules\Doctors\Support\DoctorScope;
use App\Modules\Prescriptions\Data\TemplateInputData;
use App\Modules\Prescriptions\Models\RxTemplate;
use App\Modules\Prescriptions\Support\RxDefaults;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class RxTemplateSyncer extends BaseSyncer
{
    public function type(): SyncType
    {
        return SyncType::RxTemplate;
    }

    public function deletable(): bool
    {
        return true;
    }

    public function visible(DoctorScope $scope): Builder
    {
        return $this->ownedIf($scope, AssistantPermission::PrescriptionsDraft);
    }

    public function export(Model $model): array
    {
        return $this->envelope($model, ['name' => $model->name, 'group' => $model->group_name, 'content' => RxDefaults::expose($model->content)]);
    }

    public function rules(array $data): array
    {
        return [
            ...TemplateInputData::rules(),
        ];
    }

    public function store(DoctorScope $scope, ?Model $existing, string $uuid, array $data, CarbonImmutable $madeAt): Model
    {
        $this->doctorOnly($scope);

        unset($data['content']['history'], $data['content']['vitals'], $data['content']['bodyMetrics']);
        $template = $existing ?? new RxTemplate(['doctor_id' => $scope->doctorId, 'uuid' => $uuid]);

        return $this->save($template, [
            'name' => $data['name'],
            'group_name' => filled($data['group'] ?? null) ? trim((string) $data['group']) : null,
            'content' => $data['content'],
        ]);
    }
}
