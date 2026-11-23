<?php

declare(strict_types=1);

namespace App\Modules\Desktop\Http\Controllers\Api;

use App\Modules\Desktop\Models\Device;
use App\Modules\Desktop\Services\BootstrapService;
use App\Modules\Desktop\Services\SyncService;
use App\Support\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class SyncController extends ApiController
{
    public function __construct(
        private readonly SyncService $sync,
        private readonly BootstrapService $bootstrap,
    ) {}

    public function bootstrap(Request $request, string $dataset): JsonResponse
    {
        abort_unless(in_array($dataset, BootstrapService::DATASETS, true), 404);

        $validated = $request->validate([
            'after' => ['nullable', 'integer', 'min:0'],
            'limit' => ['nullable', 'integer', 'between:1,5000'],
        ]);

        return $this->ok($this->bootstrap->page($dataset, (int) ($validated['after'] ?? 0), (int) ($validated['limit'] ?? 2000), $this->device($request)->doctor_id));
    }

    public function pull(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'cursor' => ['nullable', 'integer', 'min:0'],
            'limit' => ['nullable', 'integer', 'between:1,500'],
        ]);

        return $this->ok($this->sync->pull($this->device($request), (int) ($validated['cursor'] ?? 0), (int) ($validated['limit'] ?? 200)));
    }

    public function push(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'changes' => ['required', 'array', 'max:100'],
            'changes.*.type' => ['required', 'string'],
            'changes.*.uuid' => ['required', 'uuid'],
            'changes.*.operation' => ['required', 'in:upsert,delete'],
            'changes.*.data' => ['nullable', 'array'],
            'changes.*.base_updated_at' => ['nullable', 'date'],
            'changes.*.updated_at' => ['nullable', 'date'],
        ]);

        return $this->ok($this->sync->push($this->device($request), $validated['changes']));
    }

    public function status(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'pending' => ['nullable', 'array'],
            'pending.*' => ['integer', 'min:0'],
            'failed' => ['nullable', 'integer', 'min:0'],
            'last_synced_at' => ['nullable', 'date'],
            'app_version' => ['nullable', 'string', 'max:20'],
        ]);

        return $this->ok($this->sync->status($this->device($request), $validated));
    }

    private function device(Request $request): Device
    {
        return $request->attributes->get('device');
    }
}
