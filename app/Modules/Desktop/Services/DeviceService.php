<?php

declare(strict_types=1);

namespace App\Modules\Desktop\Services;

use App\Modules\Auth\Actions\VerifyCredentialsAction;
use App\Modules\Auth\Data\LoginData;
use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Desktop\Models\Device;
use App\Modules\Doctors\Models\Doctor;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final readonly class DeviceService
{
    public function __construct(private VerifyCredentialsAction $credentials) {}

    public function register(string $email, string $password, array $info): array
    {
        $user = $this->credentials->handle(new LoginData($email, $password));

        if ($user->role !== UserRole::Doctor) {
            throw ValidationException::withMessages(['email' => __('desktop::messages.doctors_only')]);
        }

        $doctor = Doctor::query()->where('user_id', $user->id)->first()
            ?? throw ValidationException::withMessages(['email' => __('desktop::messages.no_profile')]);

        return DB::transaction(function () use ($user, $doctor, $info): array {
            $device = Device::query()->firstOrNew(['user_id' => $user->id, 'uid' => $info['uid']]);
            $device->fill([
                'doctor_id' => $doctor->id,
                'name' => $info['name'],
                'platform' => $info['platform'] ?? null,
                'app_version' => $info['app_version'] ?? null,
                'revoked_at' => null,
                'last_seen_at' => now(),
            ]);
            $device->code ??= $this->code();
            $device->save();

            if ($device->token_id) {
                $user->tokens()->whereKey($device->token_id)->delete();
            }

            $token = $user->createToken("desktop:{$device->uid}", ['desktop']);
            $device->update(['token_id' => $token->accessToken->id, 'cursor' => 0]);

            return ['token' => $token->plainTextToken, 'device' => $device->refresh(), 'user' => $user, 'doctor' => $doctor];
        });
    }

    public function revoke(Device $device): void
    {
        if ($device->token_id) {
            User::query()->find($device->user_id)?->tokens()->whereKey($device->token_id)->delete();
        }

        $device->update(['revoked_at' => now(), 'token_id' => null]);
    }

    private function code(): string
    {
        do {
            $code = strtoupper(Str::random(4));
        } while (preg_match('/^[A-Z0-9]{4}$/', $code) !== 1 || Device::query()->where('code', $code)->exists());

        return $code;
    }
}
