<?php

namespace App\Modules\Desktop\Services;

use App\Modules\Desktop\Enums\SyncType;
use App\Modules\Desktop\Models\Device;
use App\Modules\Desktop\Models\SyncChange;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The changes a device has not seen. For a doctor's device: the doctor's own, and those meant for everyone. For a clinic's:
 * its bills, and the appointments of the doctors it takes appointments for.
 */
final class SyncFeed
{
    /**
     * Ids are given out before a save is committed, so a slower save can appear behind a faster one. The page stops in
     * front of the first save still in progress; otherwise the device's cursor would pass it and never return.
     *
     * @param  list<int>  $doctorIds  of whom a clinic's device gets the appointments
     * @return array{changes: Collection<int, SyncChange>, has_more: bool}
     */
    public function after(Device $device, int $cursor, int $limit, array $doctorIds = []): array
    {
        $started = $this->startedIds($device, $cursor, $limit + 1, $doctorIds);
        $saved = $this->merged($device, $cursor, $limit + 1, $doctorIds, fn (Builder $query): Collection => $query->get());
        $unfinished = $started->diff($saved->pluck('id'))->min();

        if ($unfinished !== null) {
            $saved = $saved->where('id', '<', $unfinished)->values();
        }

        return ['changes' => $saved->take($limit), 'has_more' => $saved->count() > $limit];
    }

    /** @param  list<int>  $doctorIds */
    public function count(Device $device, int $cursor, array $doctorIds = []): int
    {
        return array_sum(array_map(fn (Builder $source): int => $source->where('id', '>', $cursor)->count(), $this->sources($device, $doctorIds)));
    }

    /** @param  list<int>  $doctorIds */
    public function head(Device $device, array $doctorIds = []): int
    {
        return max(array_map(fn (Builder $source): int => (int) $source->max('id'), $this->sources($device, $doctorIds)));
    }

    /**
     * Ids including those of saves that are not committed yet.
     *
     * @param  list<int>  $doctorIds
     */
    private function startedIds(Device $device, int $cursor, int $limit, array $doctorIds): Collection
    {
        return $this->merged($device, $cursor, $limit, $doctorIds, function (Builder $query): Collection {
            if (DB::transactionLevel() === 0) {
                DB::statement('SET TRANSACTION ISOLATION LEVEL READ UNCOMMITTED');
            }

            return $query->get(['id']);
        })->pluck('id');
    }

    /** @param  list<int>  $doctorIds */
    private function merged(Device $device, int $cursor, int $limit, array $doctorIds, callable $read): Collection
    {
        return collect($this->sources($device, $doctorIds))
            ->flatMap(fn (Builder $source): Collection => $read($source->where('id', '>', $cursor)->orderBy('id')->limit($limit))->toBase())
            ->sortBy('id')->take($limit)->values();
    }

    /**
     * @param  list<int>  $doctorIds
     * @return list<Builder>
     */
    private function sources(Device $device, array $doctorIds): array
    {
        if ($device->organization_id !== null) {
            return [
                SyncChange::query()->where('organization_id', $device->organization_id),
                SyncChange::query()->whereIn('doctor_id', $doctorIds)->where('syncable_type', SyncType::Appointment->value),
            ];
        }

        $understood = fn (): Builder => SyncChange::query()->whereNotIn('syncable_type', SyncType::unknownTo($device->protocol));

        return [
            $understood()->where('doctor_id', $device->doctor_id),
            $understood()->whereNull('doctor_id')->whereNull('organization_id')
                ->when($device->protocol < SyncType::OFFLINE_PROTOCOL, fn (Builder $query) => $query->whereRaw('1 = 0')),
        ];
    }
}
