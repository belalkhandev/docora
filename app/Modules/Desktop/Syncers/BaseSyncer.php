<?php

namespace App\Modules\Desktop\Syncers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

abstract class BaseSyncer implements Syncer
{
    public function find(int $doctorId, string $uuid): ?Model
    {
        return $this->type()->model()::query()->where('doctor_id', $doctorId)->where('uuid', $uuid)->first();
    }

    public function wasDeleted(int $doctorId, string $uuid): bool
    {
        $model = $this->type()->model();

        return in_array(SoftDeletes::class, class_uses_recursive($model), true)
            && $model::onlyTrashed()->where('doctor_id', $doctorId)->where('uuid', $uuid)->exists();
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
