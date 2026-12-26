<?php

namespace App\Modules\Desktop\Services;

use App\Modules\Desktop\Enums\SyncType;
use App\Modules\Desktop\Models\Device;
use App\Modules\Desktop\Models\SyncChange;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** The changes a device has not seen: its doctor's own, and those meant for everyone. */
final class SyncFeed
{
    /**
     * Ids are given out before a save is committed, so a slower save can appear behind a faster one. The page stops in
     * front of the first save still in progress; otherwise the device's cursor would pass it and never return.
     *
     * @return array{changes: Collection<int, SyncChange>, has_more: bool}
     */
    public function after(Device $device, int $cursor, int $limit): array
    {
        $started = $this->startedIds($device, $cursor, $limit + 1);
        $saved = $this->merged($device, $cursor, $limit + 1, fn (Builder $query): Collection => $query->get());
        $unfinished = $started->diff($saved->pluck('id'))->min();

        if ($unfinished !== null) {
            $saved = $saved->where('id', '<', $unfinished)->values();
        }

        return ['changes' => $saved->take($limit), 'has_more' => $saved->count() > $limit];
    }

    public function count(Device $device, int $cursor): int
    {
        return $this->own($device)->where('id', '>', $cursor)->count() + $this->forEveryone($device)->where('id', '>', $cursor)->count();
    }

    public function head(int $doctorId): int
    {
        return max((int) SyncChange::query()->where('doctor_id', $doctorId)->max('id'), (int) SyncChange::query()->whereNull('doctor_id')->max('id'));
    }

    /** Ids including those of saves that are not committed yet. */
    private function startedIds(Device $device, int $cursor, int $limit): Collection
    {
        return $this->merged($device, $cursor, $limit, function (Builder $query): Collection {
            if (DB::transactionLevel() === 0) {
                DB::statement('SET TRANSACTION ISOLATION LEVEL READ UNCOMMITTED');
            }

            return $query->get(['id']);
        })->pluck('id');
    }

    private function merged(Device $device, int $cursor, int $limit, callable $read): Collection
    {
        $page = fn (Builder $query): Collection => $read($query->where('id', '>', $cursor)->orderBy('id')->limit($limit))->toBase();

        return $page($this->own($device))->merge($page($this->forEveryone($device)))->sortBy('id')->take($limit)->values();
    }

    private function own(Device $device): Builder
    {
        return $this->understood($device)->where('doctor_id', $device->doctor_id);
    }

    private function forEveryone(Device $device): Builder
    {
        return $this->understood($device)->whereNull('doctor_id')
            ->when($device->protocol < SyncType::OFFLINE_PROTOCOL, fn (Builder $query) => $query->whereRaw('1 = 0'));
    }

    private function understood(Device $device): Builder
    {
        return SyncChange::query()->whereNotIn('syncable_type', SyncType::unknownTo($device->protocol));
    }
}
