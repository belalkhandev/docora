<?php

namespace App\Modules\Desktop\Syncers;

use App\Modules\Desktop\Enums\SyncType;
use Illuminate\Database\Eloquent\Model;

interface Syncer
{
    public function type(): SyncType;

    public function find(int $doctorId, string $uuid): ?Model;

    public function wasDeleted(int $doctorId, string $uuid): bool;

    public function export(Model $model): array;

    public function store(int $doctorId, ?Model $existing, string $uuid, array $data): Model;

    public function rules(): array;

    public function deletable(): bool;
}
