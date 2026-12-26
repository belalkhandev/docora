<?php

namespace App\Modules\Desktop\Syncers;

use App\Modules\Assistants\Enums\AssistantPermission;
use App\Modules\Desktop\Models\SyncAlias;
use App\Modules\Desktop\Support\SyncRejected;
use App\Modules\Doctors\Support\DoctorScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

abstract class BaseSyncer implements Syncer
{
    public function find(int $doctorId, string $uuid): ?Model
    {
        $owned = fn (): Builder => $this->type()->model()::query()->where('doctor_id', $doctorId)->lockForUpdate();

        return $owned()->where('uuid', $uuid)->first() ?? $owned()->whereKey($this->aliasOf($doctorId, $uuid) ?? 0)->first();
    }

    public function wasDeleted(int $doctorId, string $uuid): bool
    {
        $model = $this->type()->model();

        return in_array(SoftDeletes::class, class_uses_recursive($model), true)
            && $model::onlyTrashed()->where('doctor_id', $doctorId)
                ->where(fn (Builder $query) => $query->where('uuid', $uuid)->orWhere('id', $this->aliasOf($doctorId, $uuid) ?? 0))
                ->exists();
    }

    public function onlineId(Model $model): int
    {
        return (int) $model->getKey();
    }

    public function isAhead(Model $existing, array $data): bool
    {
        return false;
    }

    public function deletable(): bool
    {
        return false;
    }

    public function delete(DoctorScope $scope, Model $existing): void
    {
        $this->doctorOnly($scope);
        $existing->delete();
    }

    protected function aliasOf(int $doctorId, string $uuid): ?int
    {
        return SyncAlias::query()->where('doctor_id', $doctorId)->where('syncable_type', $this->type()->value)->where('uuid', $uuid)->value('syncable_id');
    }

    /** The doctor's rows, or none when the assistant has none of the permissions. */
    protected function ownedIf(DoctorScope $scope, AssistantPermission ...$permissions): Builder
    {
        return $this->type()->model()::query()
            ->where('doctor_id', $scope->doctorId)
            ->when(! $scope->can(...$permissions), fn (Builder $query) => $query->whereRaw('1 = 0'));
    }

    protected function requires(DoctorScope $scope, AssistantPermission ...$permissions): void
    {
        if (! $scope->can(...$permissions)) {
            throw SyncRejected::notAllowed();
        }
    }

    protected function doctorOnly(DoctorScope $scope): void
    {
        if ($scope->isAssistant()) {
            throw SyncRejected::notAllowed();
        }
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
