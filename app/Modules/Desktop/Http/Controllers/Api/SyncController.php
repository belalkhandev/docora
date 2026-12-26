<?php

namespace App\Modules\Desktop\Http\Controllers\Api;

use App\Modules\Assistants\Enums\AssistantPermission;
use App\Modules\Desktop\Models\Device;
use App\Modules\Desktop\Services\BootstrapService;
use App\Modules\Desktop\Services\SyncService;
use App\Modules\Doctors\Support\DoctorScope;
use App\Support\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class SyncController extends ApiController
{
    public const array PULL_RULES = [
        'cursor' => ['nullable', 'integer', 'min:0'],
        'limit' => ['nullable', 'integer', 'between:1,500'],
    ];

    public const array PUSH_RULES = [
        'changes' => ['required', 'array', 'max:100'],
        'changes.*.id' => ['nullable', 'uuid', 'distinct'],
        'changes.*.type' => ['required', 'string'],
        'changes.*.uuid' => ['required', 'uuid'],
        'changes.*.operation' => ['required', 'in:upsert,delete'],
        'changes.*.data' => ['nullable', 'array'],
        'changes.*.base_version' => ['nullable', 'integer', 'min:0'],
        'changes.*.base_updated_at' => ['nullable', 'date'],
        'changes.*.updated_at' => ['nullable', 'date'],
    ];

    public const array STATUS_RULES = [
        'pending' => ['nullable', 'array'],
        'pending.*' => ['integer', 'min:0'],
        'failed' => ['nullable', 'integer', 'min:0'],
        'last_synced_at' => ['nullable', 'date'],
        'app_version' => ['nullable', 'string', 'max:20'],
    ];

    public function __construct(
        private readonly SyncService $sync,
        private readonly BootstrapService $bootstrap,
    ) {}

    public function bootstrap(Request $request, string $dataset, DoctorScope $scope): JsonResponse
    {
        abort_unless(in_array($dataset, BootstrapService::DATASETS, true), 404);
        abort_unless($scope->can(AssistantPermission::PrescriptionsDraft), 403);

        $validated = $request->validate([
            'after' => ['nullable', 'integer', 'min:0'],
            'limit' => ['nullable', 'integer', 'between:1,5000'],
        ]);

        return $this->ok($this->bootstrap->page($dataset, (int) ($validated['after'] ?? 0), (int) ($validated['limit'] ?? 2000), $this->device($request)));
    }

    public function pull(Request $request, DoctorScope $scope): JsonResponse
    {
        $validated = $request->validate(self::PULL_RULES);

        return $this->ok($this->sync->pull($this->device($request), $scope, (int) ($validated['cursor'] ?? 0), (int) ($validated['limit'] ?? 200)));
    }

    /** Patients a browser had let go, because they were not seen for long, and needs again. */
    public function patients(Request $request, DoctorScope $scope): JsonResponse
    {
        $validated = $request->validate([
            'uuids' => ['nullable', 'array', 'max:50'],
            'uuids.*' => ['uuid'],
            'phones' => ['nullable', 'array', 'max:50'],
            'phones.*' => ['string', 'max:20'],
        ]);

        return $this->ok(['changes' => $this->sync->patients($scope, $validated['uuids'] ?? [], $validated['phones'] ?? [])]);
    }

    public function push(Request $request, DoctorScope $scope): JsonResponse
    {
        $validated = $request->validate(self::PUSH_RULES);

        return $this->ok($this->sync->push($this->device($request), $scope, $validated['changes']));
    }

    public function status(Request $request): JsonResponse
    {
        $validated = $request->validate(self::STATUS_RULES);

        return $this->ok($this->sync->status($this->device($request), $validated));
    }

    private function device(Request $request): Device
    {
        return $request->attributes->get('device');
    }
}
