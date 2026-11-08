<?php

declare(strict_types=1);

namespace App\Modules\Desktop\Services;

use App\Modules\Desktop\Enums\SyncType;
use App\Modules\Desktop\Models\SyncChange;
use App\Modules\Desktop\Support\SyncContext;
use Illuminate\Database\Eloquent\Model;

final class SyncRecorder
{
    public function __construct(private readonly SyncContext $context) {}

    public function upserted(Model $model): void
    {
        $this->record($model, 'upsert');
    }

    public function deleted(Model $model): void
    {
        $this->record($model, 'delete');
    }

    private function record(Model $model, string $operation): void
    {
        if ($model->doctor_id === null) {
            return;
        }

        SyncChange::query()->create([
            'doctor_id' => $model->doctor_id,
            'syncable_type' => SyncType::forModel($model)->value,
            'syncable_id' => $model->getKey(),
            'uuid' => $model->uuid,
            'operation' => $operation,
            'origin_device_id' => $this->context->deviceId(),
        ]);
    }
}
