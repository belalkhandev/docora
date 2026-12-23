<?php

namespace App\Modules\Desktop\Services;

use App\Modules\Desktop\Enums\SyncType;
use App\Modules\Desktop\Models\Device;
use App\Modules\Desktop\Models\SyncChange;
use App\Modules\Desktop\Support\SyncContext;
use App\Modules\Desktop\Syncers\SyncerRegistry;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final readonly class SyncService
{
    public function __construct(
        private SyncerRegistry $syncers,
        private SyncContext $context,
    ) {}

    public function pull(Device $device, int $cursor, int $limit): array
    {
        $changes = SyncChange::query()
            ->where('doctor_id', $device->doctor_id)
            ->where('id', '>', $cursor)
            ->orderBy('id')
            ->limit($limit + 1)
            ->get();

        $hasMore = $changes->count() > $limit;
        $page = $changes->take($limit);
        $latest = $page->groupBy(fn (SyncChange $change): string => $change->syncable_type.':'.$change->syncable_id)
            ->map(fn ($group) => $group->last());

        $models = [];

        foreach ($latest->groupBy('syncable_type') as $type => $group) {
            $class = SyncType::from($type)->model();
            $models[$type] = $class::query()->whereIn('id', $group->pluck('syncable_id'))->get()->keyBy('id');
        }

        $items = [];

        foreach ($latest as $change) {
            $type = SyncType::from($change->syncable_type);
            $model = $models[$change->syncable_type]->get($change->syncable_id);
            $exists = $change->operation === 'upsert' && $model !== null;

            $items[] = [
                'type' => $type->value,
                'uuid' => $change->uuid,
                'operation' => $exists ? 'upsert' : 'delete',
                'data' => $exists ? $this->syncers->for($type)->export($model) : null,
                'updated_at' => $exists ? $model->updated_at?->toIso8601String() : $change->created_at?->toIso8601String(),
            ];
        }

        $next = $page->isEmpty() ? $cursor : (int) $page->last()->id;

        $device->update(['cursor' => max($device->cursor, $next), 'last_pulled_at' => now(), 'last_seen_at' => now()]);

        return ['changes' => $items, 'cursor' => $next, 'has_more' => $hasMore];
    }

    public function push(Device $device, array $changes): array
    {
        $results = array_map(fn (array $change): array => $this->apply($device, $change), $changes);

        $device->update(['last_pushed_at' => now(), 'last_seen_at' => now()]);

        return ['results' => $results];
    }

    public function status(Device $device, array $report): array
    {
        $device->update([
            'pending' => $report['pending'] ?? [],
            'failed_count' => (int) ($report['failed'] ?? 0),
            'app_version' => $report['app_version'] ?? $device->app_version,
            'last_synced_at' => $report['last_synced_at'] ?? $device->last_synced_at,
            'last_seen_at' => now(),
        ]);

        return [
            'server_time' => now()->toIso8601String(),
            'head' => $this->head($device->doctor_id),
            'pending_pull' => $this->pendingPull($device),
        ];
    }

    public function head(int $doctorId): int
    {
        return (int) SyncChange::query()->where('doctor_id', $doctorId)->max('id');
    }

    public function pendingPull(Device $device): int
    {
        return SyncChange::query()->where('doctor_id', $device->doctor_id)->where('id', '>', $device->cursor)->count();
    }

    private function apply(Device $device, array $change): array
    {
        $base = ['type' => $change['type'], 'uuid' => $change['uuid']];
        $type = SyncType::tryFrom($change['type']);

        if ($type === null) {
            return [...$base, 'status' => 'rejected', 'record' => null, 'message' => 'Unknown type.'];
        }

        if (! $type->pushable()) {
            return [...$base, 'status' => 'rejected', 'record' => null, 'message' => 'This record is read-only on devices.'];
        }

        $syncer = $this->syncers->for($type);

        try {
            return DB::transaction(fn (): array => $this->context->within($device->id, function () use ($device, $change, $syncer, $base): array {
                $existing = $syncer->find($device->doctor_id, $change['uuid']);

                if (($change['operation'] ?? 'upsert') === 'delete') {
                    return $this->remove($syncer, $existing, $base);
                }

                if ($existing === null && $syncer->wasDeleted($device->doctor_id, $change['uuid'])) {
                    return [...$base, 'status' => 'rejected', 'record' => null, 'message' => 'This record was deleted online.'];
                }

                if ($existing && $this->isConflict($existing, $change)) {
                    return [...$base, 'status' => 'conflict', 'record' => $syncer->export($existing), 'message' => 'The server copy is newer.'];
                }

                $data = Validator::make($change['data'] ?? [], $syncer->rules())->validate();
                $saved = $syncer->store($device->doctor_id, $existing, $change['uuid'], $data);

                return [...$base, 'status' => 'applied', 'record' => $syncer->export($saved), 'message' => null];
            }));
        } catch (ValidationException $exception) {
            return [...$base, 'status' => 'rejected', 'record' => null, 'message' => collect($exception->errors())->flatten()->implode(' ')];
        }
    }

    private function remove($syncer, ?Model $existing, array $base): array
    {
        if (! $syncer->deletable()) {
            return [...$base, 'status' => 'rejected', 'record' => null, 'message' => 'This record cannot be deleted.'];
        }

        $existing?->delete();

        return [...$base, 'status' => 'applied', 'record' => null, 'message' => null];
    }

    private function isConflict(Model $existing, array $change): bool
    {
        $base = $change['base_updated_at'] ?? null;

        if ($base === null) {
            return false;
        }

        $current = $existing->updated_at;

        if ($current === null) {
            return false;
        }

        $incomingStatus = $change['data']['status'] ?? null;
        $lockedOnServer = in_array($existing->status->value ?? null, ['finalized', 'voided'], true) && $incomingStatus === 'draft';

        return $current->greaterThan(CarbonImmutable::parse($base)) || $lockedOnServer;
    }
}
