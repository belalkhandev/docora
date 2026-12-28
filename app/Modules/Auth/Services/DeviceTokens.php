<?php

namespace App\Modules\Auth\Services;

use App\Modules\Auth\Models\DeviceToken;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** The phones that get push notifications, each with the sign-in it belongs to. */
final class DeviceTokens
{
    /** @param  array{user_id?: int, personal_access_token_id?: int|null, patient_session_id?: int}  $owner */
    public function register(Request $request, array $owner): DeviceToken
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'max:255'],
            'platform' => ['required', Rule::in(['android', 'ios'])],
            'name' => ['nullable', 'string', 'max:100'],
        ]);

        return DeviceToken::query()->updateOrCreate(['token' => $data['token']], [
            'user_id' => null, 'personal_access_token_id' => null, 'patient_session_id' => null, ...$owner,
            'platform' => $data['platform'], 'name' => $data['name'] ?? null, 'last_seen_at' => now(),
        ]);
    }

    /** @param  array{user_id?: int, patient_session_id?: int}  $owner */
    public function forget(Request $request, array $owner): void
    {
        $token = $request->validate(['token' => ['required', 'string', 'max:255']])['token'];

        DeviceToken::query()->where($owner)->where('token', $token)->delete();
    }
}
