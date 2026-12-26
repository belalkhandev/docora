<?php

namespace App\Modules\Desktop\Services;

use App\Modules\Auth\Actions\VerifyCredentialsAction;
use App\Modules\Auth\Data\LoginData;
use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use App\Modules\Desktop\Enums\SyncType;
use App\Modules\Desktop\Models\Device;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Doctors\Support\DoctorScope;
use App\Modules\Prescriptions\Services\RxSettingsService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

final readonly class DeviceService
{
    public function __construct(private VerifyCredentialsAction $credentials, private RxSettingsService $settings) {}

    public function register(string $email, string $password, array $info): array
    {
        $user = $this->credentials->handle(new LoginData($email, $password));

        if ($user->role !== UserRole::Doctor) {
            throw ValidationException::withMessages(['email' => __('desktop::messages.doctors_only')]);
        }

        $doctor = Doctor::query()->where('user_id', $user->id)->first()
            ?? throw ValidationException::withMessages(['email' => __('desktop::messages.no_profile')]);

        return DB::transaction(function () use ($user, $doctor, $info): array {
            $device = $this->remember($user, $doctor->id, $info, protocol: 1);

            if ($device->token_id) {
                $user->tokens()->whereKey($device->token_id)->delete();
            }

            $token = $user->createToken("desktop:{$device->uid}", ['desktop']);
            $device->update(['token_id' => $token->accessToken->id, 'cursor' => 0, 'scope_key' => null]);

            return ['token' => $token->plainTextToken, 'device' => $device->refresh(), 'user' => $user, 'doctor' => $doctor];
        });
    }

    /**
     * Sets up the phone or browser the person is already signed in on. It keeps using that sign-in's token.
     *
     * @param  array{uid: string, name: string, platform?: string|null, app_version?: string|null}  $info
     */
    public function registerSignedIn(User $user, DoctorScope $scope, PersonalAccessToken $token, array $info): Device
    {
        return DB::transaction(function () use ($user, $scope, $token, $info): Device {
            $device = $this->remember($user, $scope->doctorId, $info, SyncType::OFFLINE_PROTOCOL);

            if ($device->token_id !== null && $device->token_id !== $token->id) {
                $user->tokens()->whereKey($device->token_id)->delete();
            }

            Device::query()->where('token_id', $token->id)->whereKeyNot($device->id)->update(['token_id' => null]);
            $device->update(['token_id' => $token->id, 'cursor' => 0, 'scope_key' => null]);
            $this->settings->get($scope);

            return $device->refresh();
        });
    }

    private function remember(User $user, int $doctorId, array $info, int $protocol): Device
    {
        $device = Device::query()->firstOrNew(['user_id' => $user->id, 'uid' => $info['uid']]);
        $device->fill([
            'doctor_id' => $doctorId,
            'name' => $info['name'],
            'platform' => $info['platform'] ?? null,
            'app_version' => $info['app_version'] ?? null,
            'protocol' => $protocol,
            'revoked_at' => null,
            'last_seen_at' => now(),
        ]);
        $device->code ??= $this->code();
        $device->save();

        return $device;
    }

    public function revoke(Device $device): void
    {
        if ($device->token_id) {
            User::query()->find($device->user_id)?->tokens()->whereKey($device->token_id)->delete();
        }

        $device->update(['revoked_at' => now(), 'token_id' => null]);
    }

    /** Also true for a device nobody knows. */
    public function isRemoved(string $uid): bool
    {
        return Device::query()->where('uid', $uid)->whereNull('revoked_at')->doesntExist();
    }

    private function code(): string
    {
        do {
            $code = strtoupper(Str::random(4));
        } while (preg_match('/^[A-Z0-9]{4}$/', $code) !== 1 || Device::query()->where('code', $code)->exists());

        return $code;
    }
}
