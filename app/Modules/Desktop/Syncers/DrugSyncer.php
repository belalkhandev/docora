<?php

declare(strict_types=1);

namespace App\Modules\Desktop\Syncers;

use App\Modules\Desktop\Enums\SyncType;
use App\Modules\Prescriptions\Models\Drug;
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
            'source' => $model->source,
            'doctor_id' => $model->doctor_id,
            'organization_id' => $model->organization_id,
            'is_active' => $model->is_active,
            'display_name' => $model->display_name,
        ]);
    }

    public function store(int $doctorId, ?Model $existing, string $uuid, array $data): Model
    {
        throw new LogicException('Drugs are read-only on devices.');
    }

    public function rules(): array
    {
        return [];
    }
}
