<?php

namespace App\Modules\Desktop\Syncers;

use App\Modules\Assistants\Enums\AssistantPermission;
use App\Modules\Desktop\Enums\SyncType;
use App\Modules\Doctors\Support\DoctorScope;
use App\Modules\Prescriptions\Models\Drug;
use App\Modules\Prescriptions\Support\DrugKey;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * Read-only: exports a drug row in the same shape the bootstrap sends. Devices never push drugs.
 */
final class DrugSyncer extends BaseSyncer
{
    public function type(): SyncType
    {
        return SyncType::Drug;
    }

    public function find(int $doctorId, string $uuid): ?Model
    {
        return null;
    }

    public function visible(DoctorScope $scope): Builder
    {
        return Drug::query()->when(! $scope->can(AssistantPermission::PrescriptionsDraft), fn (Builder $query) => $query->whereRaw('1 = 0'));
    }

    public function export(Model $model): array
    {
        /** @var Drug $model */
        return $this->envelope($model, [
            'id' => $model->id,
            'brand' => $model->brand,
            'generic' => $model->generic,
            'form' => $model->form,
            'strength' => $model->strength,
            'company' => $model->company,
            'pack' => $model->pack,
            'price' => $model->price,
            'classes' => $model->classes ?? [],
            'doctor_id' => $model->doctor_id,
            'organization_id' => $model->organization_id,
            'is_active' => $model->is_active,
            'display_name' => $model->display_name,
            'match_key' => DrugKey::for($model),
        ]);
    }

    public function store(DoctorScope $scope, ?Model $existing, string $uuid, array $data, CarbonImmutable $madeAt): Model
    {
        throw new LogicException('Drugs are read-only on devices.');
    }

    public function rules(array $data): array
    {
        return [];
    }
}
