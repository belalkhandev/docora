<?php

namespace App\Modules\Desktop\Services;

use App\Modules\Auth\Support\PhoneNumber;
use App\Modules\Billing\Enums\Feature;
use App\Modules\Billing\Enums\Stage;
use App\Modules\Billing\Services\DoctorAccess;
use App\Modules\Desktop\Enums\SyncType;
use App\Modules\Desktop\Models\Device;
use App\Modules\Desktop\Models\SyncAlias;
use App\Modules\Desktop\Models\SyncChange;
use App\Modules\Desktop\Models\SyncReceipt;
use App\Modules\Desktop\Support\SyncContext;
use App\Modules\Desktop\Support\SyncRejected;
use App\Modules\Desktop\Syncers\Exporter;
use App\Modules\Desktop\Syncers\Syncer;
use App\Modules\Desktop\Syncers\SyncerRegistry;
use App\Modules\Doctors\Support\DoctorScope;
use App\Modules\Prescriptions\Models\DoctorPatient;
use App\Modules\Prescriptions\Models\PatientVital;
use App\Modules\Prescriptions\Models\Prescription;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

final readonly class SyncService
{
    /** How long a device may work without contact, and how far back the time of a change is believed. */
    public const int OFFLINE_DAYS = 7;

    public function __construct(
        private SyncerRegistry $syncers,
        private SyncContext $context,
        private SyncFeed $feed,
        private DoctorAccess $access,
    ) {}

    public function pull(Device $device, DoctorScope $scope, int $cursor, int $limit): array
    {
        return $this->page($device, $cursor, $limit, $this->scopeKey($scope), function (SyncType $type) use ($scope): array {
            $syncer = $this->syncers->for($type);

            return [$syncer, $syncer->visible($scope)];
        });
    }

    /**
     * The next changes for a device. A new scope key means that what the person may see has changed, so it starts again.
     *
     * @param  callable(SyncType): array{0: Exporter, 1: Builder}  $reads  how a type is written, and which records may be seen
     * @param  list<int>  $doctorIds  of whom a clinic's device gets the appointments
     */
    public function page(Device $device, int $cursor, int $limit, string $scopeKey, callable $reads, array $doctorIds = []): array
    {
        if ($cursor > 0 && $device->scope_key !== null && $device->scope_key !== $scopeKey) {
            return ['changes' => [], 'cursor' => 0, 'has_more' => true, 'reset' => true];
        }

        ['changes' => $page, 'has_more' => $hasMore] = $this->feed->after($device, $cursor, $limit, $doctorIds);
        $items = [];

        foreach ($page->groupBy('syncable_type') as $type => $changes) {
            $items = [...$items, ...$this->export(SyncType::from($type), $changes, ...$reads(SyncType::from($type)))];
        }

        $next = $page->isEmpty() ? $cursor : (int) $page->last()->id;

        $device->update([
            'cursor' => $cursor === 0 ? $next : max($device->cursor, $next),
            'last_pulled_at' => now(),
            'last_seen_at' => now(),
            ...($cursor === 0 ? ['scope_key' => $scopeKey] : []),
        ]);

        return ['changes' => collect($items)->sortBy('position')->map(fn (array $item): array => array_diff_key($item, ['position' => true]))->values()->all(), 'cursor' => $next, 'has_more' => $hasMore, 'reset' => false];
    }

    /**
     * Patients with their prescriptions and vital signs, in the words of the list of changes.
     *
     * @param  list<string>  $uuids
     * @param  list<string>  $phones
     * @return list<array<string, mixed>>
     */
    public function patients(DoctorScope $scope, array $uuids, array $phones): array
    {
        $numbers = array_merge([], ...array_map(PhoneNumber::variants(...), $phones));
        $links = DoctorPatient::query()->where('doctor_id', $scope->doctorId)
            ->where(fn (Builder $query) => $query->whereIn('uuid', $uuids)->orWhereHas('patient', fn (Builder $patient) => $patient->whereIn('phone', $numbers)))
            ->pluck('patient_id', 'id');
        $ofThem = fn (string $model): array => $model::query()->where('doctor_id', $scope->doctorId)->whereIn('patient_id', $links->values())->pluck('id')->all();

        return [
            ...$this->records(SyncType::Patient, $scope, $links->keys()->all()),
            ...$this->records(SyncType::Prescription, $scope, $ofThem(Prescription::class)),
            ...$this->records(SyncType::Vital, $scope, $ofThem(PatientVital::class)),
        ];
    }

    /**
     * @param  list<int>  $ids
     * @return list<array<string, mixed>>
     */
    private function records(SyncType $type, DoctorScope $scope, array $ids): array
    {
        $syncer = $this->syncers->for($type);
        // Versions first, for the same reason as in the list of changes.
        $versions = $this->versions($type, $ids);

        return $syncer->visible($scope)->whereIn('id', $ids)->get()->map(fn (Model $model): array => [
            'type' => $type->value,
            'uuid' => $model->getAttribute('uuid'),
            'operation' => 'upsert',
            'version' => $versions[$model->getKey()] ?? 0,
            'online_id' => $syncer->onlineId($model),
            'data' => $syncer->export($model),
        ])->values()->all();
    }

    public function push(Device $device, DoctorScope $scope, array $changes): array
    {
        $paidUntil = $this->paidUntil($device);
        $results = array_map(fn (array $change): array => $this->apply($device, $scope, $change, $paidUntil), $changes);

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
            'offline_days' => self::OFFLINE_DAYS,
            'head' => $this->feed->head($device),
            'pending_pull' => $this->pendingPull($device),
        ];
    }

    public function head(Device $device): int
    {
        return $this->feed->head($device);
    }

    public function pendingPull(Device $device): int
    {
        return $this->feed->count($device, $device->cursor);
    }

    public function scopeKey(DoctorScope $scope): string
    {
        $chambers = $scope->chamberIds;
        $permissions = $scope->permissions;

        if ($chambers !== null) {
            sort($chambers);
        }

        if ($permissions !== null) {
            sort($permissions);
        }

        return sha1((string) json_encode([$scope->doctorId, $chambers, $permissions]));
    }

    /**
     * @param  Collection<int, SyncChange>  $changes
     * @return list<array<string, mixed>>
     */
    private function export(SyncType $type, Collection $changes, Exporter $syncer, Builder $visible): array
    {
        $latest = $changes->keyBy('syncable_id');
        // Versions first: if a record changes in between, the device holds an old version and gets a conflict, never a lost change.
        $versions = $type === SyncType::Drug ? $latest->map->id : $this->versions($type, $latest->keys()->all());
        $models = $visible->whereIn('id', $latest->keys())->get()->keyBy('id');

        return $latest->map(function (SyncChange $change, int $id) use ($type, $syncer, $versions, $models): array {
            $model = $change->operation === 'upsert' ? $models->get($id) : null;

            return [
                'type' => $type->value,
                'uuid' => $change->uuid,
                'operation' => $model === null ? 'delete' : 'upsert',
                'version' => $versions[$id] ?? $change->id,
                'online_id' => $model === null ? null : $syncer->onlineId($model),
                'data' => $model === null ? null : $syncer->export($model),
                'updated_at' => $model === null ? $change->created_at?->toIso8601String() : $model->updated_at?->toIso8601String(),
                'position' => $change->id,
            ];
        })->values()->all();
    }

    /**
     * Older devices send no change id. They keep the old answers: no receipts, and times instead of versions.
     *
     * @return array<string, mixed>
     */
    private function apply(Device $device, DoctorScope $scope, array $change, ?CarbonInterface $paidUntil): array
    {
        $type = SyncType::tryFrom($change['type']);
        $refuse = fn (string $reason, string $message): array => $this->refusal($change, $reason, $message);

        if ($type === null) {
            return $refuse('unknown_type', 'Unknown type.');
        }

        if (! $type->pushable()) {
            return $refuse('read_only', 'This record is read-only on devices.');
        }

        $madeAt = $this->madeAt($change);

        if ($paidUntil?->lt($madeAt)) {
            return $refuse('subscription_required', __('desktop::messages.subscription_required'));
        }

        $syncer = $this->syncers->for($type);

        return $this->attempt($device, $change, fn (): array => $this->save($device, $scope, $syncer, $change), fn (): array => $this->current($scope, $syncer, $change['uuid']));
    }

    /** @param  array<string, mixed>  $extra */
    public function refusal(array $change, string $reason, string $message, array $extra = []): array
    {
        return [...$this->named($change), 'status' => 'rejected', 'record' => null, 'version' => null, 'code' => $reason, 'message' => $message, ...$extra];
    }

    /** @return array<string, string> */
    private function named(array $change): array
    {
        return [...(isset($change['id']) ? ['id' => $change['id']] : []), 'type' => $change['type'], 'uuid' => $change['uuid']];
    }

    /**
     * Saves one change in one step and answers for it, also when it cannot be saved.
     *
     * @param  callable(): array<string, mixed>  $save
     * @param  (callable(): array<string, mixed>)|null  $current  the server's copy, for a refusal that has to show it
     * @return array<string, mixed>
     */
    public function attempt(Device $device, array $change, callable $save, ?callable $current = null): array
    {
        $refuse = fn (string $reason, string $message, array $extra = []): array => $this->refusal($change, $reason, $message, $extra);

        try {
            return [...$this->named($change), ...DB::transaction(fn (): array => $this->context->within($device->id, $save), 3)];
        } catch (SyncRejected $exception) {
            return $refuse($exception->reason, $exception->getMessage(), $exception->showRecord && $current !== null ? $current() : []);
        } catch (ValidationException $exception) {
            return $refuse('invalid', collect($exception->errors())->flatten()->implode(' '), ['errors' => $exception->errors()]);
        } catch (ModelNotFoundException) {
            return $refuse('missing', __('desktop::messages.related_missing'));
        } catch (Throwable $exception) {
            if ($exception instanceof HttpExceptionInterface && $exception->getStatusCode() < 500) {
                return $refuse($exception->getStatusCode() === 409 ? 'locked' : 'not_allowed', $exception->getMessage() ?: __('desktop::messages.not_allowed'));
            }

            if (! isset($change['id'])) {
                throw $exception;
            }

            report($exception);

            return [...$refuse('server_error', __('desktop::messages.try_again')), 'status' => 'failed'];
        }
    }

    /** @return array<string, mixed> */
    public function save(Device $device, DoctorScope $scope, Syncer $syncer, array $change): array
    {
        $receipt = $this->claim($device, $change['id'] ?? null);

        if ($receipt !== null && ! $receipt->wasRecentlyCreated) {
            return ['status' => 'applied', 'message' => null, 'repeated' => true, ...$this->current($scope, $syncer, $change['uuid']), 'version' => $receipt->version];
        }

        $type = $syncer->type();
        $existing = $syncer->find($scope->doctorId, $change['uuid']);
        $deletes = ($change['operation'] ?? 'upsert') === 'delete';
        $data = $change['data'] ?? [];

        if ($deletes && ! $syncer->deletable()) {
            throw new SyncRejected('not_allowed', 'This record cannot be deleted.');
        }

        if ($existing !== null && ! $syncer->visible($scope)->whereKey($existing->getKey())->exists()) {
            throw SyncRejected::notAllowed();
        }

        if ($existing === null && ! $deletes && $syncer->wasDeleted($scope->doctorId, $change['uuid'])) {
            throw SyncRejected::deleted();
        }

        if ($existing !== null && ((! $deletes && $syncer->isAhead($existing, $data)) || $this->isConflict($device, $type, $existing, $change))) {
            $receipt?->delete();

            return ['status' => 'conflict', 'record' => $syncer->export($existing), 'online_id' => $syncer->onlineId($existing), 'version' => $this->version($type, $existing), 'message' => 'The server copy is newer.'];
        }

        if ($deletes) {
            if ($existing !== null) {
                $syncer->delete($scope, $existing);
            }

            $version = $existing === null ? 0 : $this->version($type, $existing);
            $receipt?->update(['version' => $version]);

            return ['status' => 'applied', 'record' => null, 'version' => $version, 'message' => null];
        }

        $saved = $syncer->store($scope, $existing, $change['uuid'], $this->validated($syncer, $data), $this->madeAt($change));
        $merged = $existing === null && $saved->uuid !== $change['uuid'];

        if ($merged) {
            SyncAlias::query()->firstOrCreate(['doctor_id' => $scope->doctorId, 'syncable_type' => $type->value, 'uuid' => $change['uuid']], ['syncable_id' => $saved->getKey()]);
        }

        $version = $this->version($type, $saved);
        $receipt?->update(['version' => $version]);

        return ['status' => 'applied', 'record' => $syncer->export($saved), 'online_id' => $syncer->onlineId($saved), 'version' => $version, 'merged' => $merged, 'message' => null];
    }

    /** Null for older devices. An existing receipt means this change was saved before and only its answer was lost. */
    private function claim(Device $device, ?string $changeId): ?SyncReceipt
    {
        return $changeId === null ? null : SyncReceipt::query()->createOrFirst(['device_id' => $device->id, 'change_id' => $changeId]);
    }

    /** Validation drops nested keys it has no rule for, but prescription content is cleaned by the model, as online. */
    private function validated(Syncer $syncer, array $data): array
    {
        $validated = Validator::make($data, $syncer->rules($data))->validate();

        return isset($validated['content']) ? [...$validated, 'content' => $data['content']] : $validated;
    }

    /** @return array{record: array<string, mixed>|null, version: int|null, online_id: int|null} */
    private function current(DoctorScope $scope, Syncer $syncer, string $uuid): array
    {
        $model = $syncer->find($scope->doctorId, $uuid);

        if ($model === null || ! $syncer->visible($scope)->whereKey($model->getKey())->exists()) {
            return ['record' => null, 'version' => null, 'online_id' => null];
        }

        return ['record' => $syncer->export($model), 'version' => $this->version($syncer->type(), $model), 'online_id' => $syncer->onlineId($model)];
    }

    /** What this device did itself does not count, such as the visit its own prescription completed. */
    private function isConflict(Device $device, SyncType $type, Model $existing, array $change): bool
    {
        if (isset($change['id'], $change['base_version'])) {
            return SyncChange::query()->where('syncable_type', $type->value)->where('syncable_id', $existing->getKey())
                ->where('id', '>', (int) $change['base_version'])
                ->where(fn ($query) => $query->whereNull('origin_device_id')->orWhere('origin_device_id', '!=', $device->id))
                ->exists();
        }

        if (isset($change['base_version'])) {
            return $this->version($type, $existing) > (int) $change['base_version'];
        }

        if (isset($change['base_updated_at'])) {
            return (bool) $existing->updated_at?->greaterThan(CarbonImmutable::parse($change['base_updated_at']));
        }

        return isset($change['id']);
    }

    /** The id of the last change recorded for it. Two changes in the same second still get different versions. */
    public function version(SyncType $type, Model $model): int
    {
        return $this->versions($type, [$model->getKey()])[$model->getKey()] ?? 0;
    }

    /**
     * @param  list<int>  $ids
     * @return array<int, int>
     */
    private function versions(SyncType $type, array $ids): array
    {
        return SyncChange::query()->where('syncable_type', $type->value)->whereIn('syncable_id', $ids)
            ->groupBy('syncable_id')->selectRaw('syncable_id, MAX(id) as version')
            ->pluck('version', 'syncable_id')->map(fn ($version): int => (int) $version)->all();
    }

    /** The device's own time for the change, within the days it may be offline, and never in the future. */
    public function madeAt(array $change): CarbonImmutable
    {
        $now = CarbonImmutable::now();

        if (! isset($change['updated_at'])) {
            return $now;
        }

        return CarbonImmutable::parse($change['updated_at'])->setTimezone(config('app.timezone'))->min($now)->max($now->subDays(self::OFFLINE_DAYS));
    }

    /** Null while the doctor has access. Otherwise the moment it ended: work done before that is still accepted. */
    private function paidUntil(Device $device): ?CarbonInterface
    {
        if ($this->access->has($device->doctor, Feature::Prescriptions)) {
            return null;
        }

        $endedAt = $this->access->effectiveUntil($device->doctor, Feature::Prescriptions)?->copy()->addDays((int) config('billing.grace_days'));
        $isRecent = $endedAt !== null && $endedAt->isPast() && $endedAt->greaterThan(now()->subDays(self::OFFLINE_DAYS));

        abort_if(! $isRecent || $this->access->stage($device->doctor) === Stage::Suspended, 403, 'subscription_required');

        return $endedAt;
    }
}
