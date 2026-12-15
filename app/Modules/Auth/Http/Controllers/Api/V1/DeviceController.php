<?php

declare(strict_types=1);

namespace App\Modules\Auth\Http\Controllers\Api\V1;

use App\Modules\Auth\Models\DeviceToken;
use App\Support\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

final class DeviceController extends ApiController
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'max:255'],
            'platform' => ['required', Rule::in(['android', 'ios'])],
            'name' => ['nullable', 'string', 'max:100'],
        ]);

        $device = DeviceToken::query()->updateOrCreate(
            ['token' => $data['token']],
            ['user_id' => $request->user()->id, 'platform' => $data['platform'], 'name' => $data['name'] ?? null, 'last_seen_at' => now()],
        );

        return $this->ok(['id' => $device->id, 'platform' => $device->platform], $device->wasRecentlyCreated ? 201 : 200);
    }

    public function destroy(Request $request): Response
    {
        $token = $request->validate(['token' => ['required', 'string', 'max:255']])['token'];

        DeviceToken::query()->where('user_id', $request->user()->id)->where('token', $token)->delete();

        return $this->noContent();
    }
}
