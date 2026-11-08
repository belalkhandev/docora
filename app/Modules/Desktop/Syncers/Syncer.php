<?php

declare(strict_types=1);

namespace App\Modules\Desktop\Syncers;

use App\Modules\Desktop\Enums\SyncType;
use Illuminate\Database\Eloquent\Model;

interface Syncer
{
    public function type(): SyncType;

    public function find(int $doctorId, string $uuid): ?Model;

    public function export(Model $model): array;

    public function store(int $doctorId, ?Model $existing, string $uuid, array $data): Model;

    public function rules(): array;

    public function deletable(): bool;
}
