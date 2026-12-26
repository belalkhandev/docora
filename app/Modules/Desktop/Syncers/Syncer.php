<?php

namespace App\Modules\Desktop\Syncers;

use App\Modules\Desktop\Enums\SyncType;
use App\Modules\Doctors\Support\DoctorScope;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

interface Syncer
{
    public function type(): SyncType;

    /** The records this person may see online, and so may keep on a device. */
    public function visible(DoctorScope $scope): Builder;

    /** Locks the record, so it cannot change between the conflict check and the save. */
    public function find(int $doctorId, string $uuid): ?Model;

    public function wasDeleted(int $doctorId, string $uuid): bool;

    public function export(Model $model): array;

    /** @param  array<string, mixed>  $data */
    public function rules(array $data): array;

    /**
     * Whether the server copy must stay as it is, whatever the device's base version was.
     *
     * @param  array<string, mixed>  $data
     */
    public function isAhead(Model $existing, array $data): bool;

    /**
     * @param  array<string, mixed>  $data
     * @param  CarbonImmutable  $madeAt  when the person made the change on the device
     */
    public function store(DoctorScope $scope, ?Model $existing, string $uuid, array $data, CarbonImmutable $madeAt): Model;

    public function deletable(): bool;

    public function delete(DoctorScope $scope, Model $existing): void;

    /** The id the rest of the API knows the record by. */
    public function onlineId(Model $model): int;
}
