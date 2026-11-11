<?php

declare(strict_types=1);

namespace App\Modules\Desktop\Syncers;

use Illuminate\Database\Eloquent\Model;

abstract class BaseSyncer implements Syncer
{
    public function find(int $doctorId, string $uuid): ?Model
    {
        return $this->type()->model()::query()->where('doctor_id', $doctorId)->where('uuid', $uuid)->first();
    }

    public function deletable(): bool
    {
        return false;
    }

    protected function envelope(Model $model, array $data): array
    {
        return [
            'uuid' => $model->uuid,
            ...$data,
            'created_at' => $model->created_at?->toIso8601String(),
            'updated_at' => $model->updated_at?->toIso8601String(),
        ];
    }

    protected function save(Model $model, array $attributes): Model
    {
        $model->fill($attributes);
        $model->save();

        return $model->refresh();
    }
}
