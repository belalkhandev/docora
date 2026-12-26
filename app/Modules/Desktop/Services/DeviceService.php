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
use App\Modules\Organizations\Enums\OrgPermission;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Support\OrgScope;
use App\Modules\Prescriptions\Services\RxSettingsService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

final readonly class DeviceService
{
    private const array ENDED = ['token_id' => null, 'session_id' => null];

    /** How long a computer nobody is signed in to stays the one that takes appointments. */
    private const int KEEPS_BOOKINGS_DAYS = 14;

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
            $device = $this->remember($user, ['doctor_id' => $doctor->id], $info, protocol: 1);

            if ($device->token_id) {
                $user->tokens()->whereKey($device->token_id)->delete();
            }

            $token = $user->createToken("desktop:{$device->uid}", ['desktop']);
            $device->update(['token_id' => $token->accessToken->id, 'cursor' => 0, 'scope_key' => null]);

            return ['token' => $token->plainTextToken, 'device' => $device->refresh(), 'user' => $user, 'doctor' => $doctor];
        });
    }

    /**
     * Sets up the browser the person is already signed in on. It keeps using that sign-in.
     *
     * @param  array{uid: string, name: string, platform?: string|null, app_version?: string|null}  $info
     */
    public function registerBrowser(User $user, DoctorScope $scope, string $sessionId, array $info): Device
    {
        return DB::transaction(function () use ($user, $scope, $sessionId, $info): Device {
            $device = $this->remember($user, ['doctor_id' => $scope->doctorId], $info, SyncType::OFFLINE_PROTOCOL);
            $device->update(['session_id' => $sessionId, 'cursor' => 0, 'scope_key' => null]);
            $this->settings->get($scope);

            return $device->refresh();
        });
    }

    /**
     * Sets up a front desk computer. The first one of an organization takes appointments without internet, so two people
     * never give the same serial.
     *
     * @param  array{uid: string, name: string, platform?: string|null, app_version?: string|null}  $info
     */
    public function registerClinicBrowser(User $user, OrgScope $scope, string $sessionId, array $info): Device
    {
        return DB::transaction(function () use ($user, $scope, $sessionId, $info): Device {
            Organization::query()->whereKey($scope->organizationId())->lockForUpdate()->firstOrFail(['id']);
            $device = $this->remember($user, ['organization_id' => $scope->organizationId()], $info, SyncType::OFFLINE_PROTOCOL);
            $holder = $this->bookingDevice($scope->organizationId());
            // Staff take turns at the same computer, and each of them is a device of their own.
            $isSameComputer = $holder !== null && $holder->uid === $device->uid;

            if ($isSameComputer) {
                $holder->update(['takes_bookings' => false]);
            }

            $device->update(['session_id' => $sessionId, 'cursor' => 0, 'scope_key' => null, 'takes_bookings' => $scope->mayUse(OrgPermission::AppointmentsManage) && ($holder === null || $isSameComputer || $device->takes_bookings)]);

            return $device->refresh();
        });
    }

    public function bookingDevice(int $organizationId): ?Device
    {
        return Device::query()->where('organization_id', $organizationId)->where('takes_bookings', true)
            ->where(fn (Builder $query) => $query->whereNull('revoked_at')->orWhere('last_seen_at', '>=', now()->subDays(self::KEEPS_BOOKINGS_DAYS)))
            ->orderByRaw('revoked_at is not null')->oldest('id')->first();
    }

    /**
     * A device as the pages that list them show it.
     *
     * @return array<string, mixed>
     */
    public function summary(Device $device, int $viewerId, int $pendingPull): array
    {
        return [
            'id' => $device->id,
            'name' => $device->name,
            'code' => $device->code,
            'used_by' => $device->user_id === $viewerId ? null : $device->user?->name,
            'platform' => $device->platform,
            'app_version' => $device->app_version,
            'last_seen_at' => $device->last_seen_at?->toIso8601String(),
            'last_pulled_at' => $device->last_pulled_at?->toIso8601String(),
            'last_pushed_at' => $device->last_pushed_at?->toIso8601String(),
            'last_synced_at' => $device->last_synced_at?->toIso8601String(),
            'registered_at' => $device->created_at->toIso8601String(),
            'revoked' => $device->isRevoked(),
            'pending' => $device->pending ?? [],
            'pending_push' => array_sum($device->pending ?? []),
            'failed' => $device->failed_count,
            'pending_pull' => $device->isRevoked() ? 0 : $pendingPull,
        ];
    }

    /**
     * Sets up the phone the person is already signed in on. It keeps using that sign-in's token.
     *
     * @param  array{uid: string, name: string, platform?: string|null, app_version?: string|null}  $info
     */
    public function registerSignedIn(User $user, DoctorScope $scope, PersonalAccessToken $token, array $info): Device
    {
        return DB::transaction(function () use ($user, $scope, $token, $info): Device {
            $device = $this->remember($user, ['doctor_id' => $scope->doctorId], $info, SyncType::OFFLINE_PROTOCOL);

            if ($device->token_id !== null && $device->token_id !== $token->id) {
                $user->tokens()->whereKey($device->token_id)->delete();
            }

            Device::query()->where('token_id', $token->id)->whereKeyNot($device->id)->update(['token_id' => null]);
            $device->update(['token_id' => $token->id, 'cursor' => 0, 'scope_key' => null]);
            $this->settings->get($scope);

            return $device->refresh();
        });
    }

    /** @param  array{doctor_id?: int, organization_id?: int}  $owner */
    private function remember(User $user, array $owner, array $info, int $protocol): Device
    {
        $device = Device::query()->firstOrNew(['user_id' => $user->id, 'uid' => $info['uid']]);
        $device->fill([
            ...['doctor_id' => null, 'organization_id' => null, ...$owner],
            'name' => $info['name'],
            'platform' => $info['platform'] ?? null,
            'app_version' => $info['app_version'] ?? null,
            'protocol' => $protocol,
            'revoked_at' => null,
            'last_seen_at' => now(),
        ]);
        $device->code ??= $this->code();
        $device->save();

        if ($protocol >= SyncType::OFFLINE_PROTOCOL) {
            // It keeps the data of one person only. Another one's old entry would make it look active after it was removed.
            Device::query()->where('uid', $device->uid)->whereKeyNot($device->id)->whereNull('revoked_at')
                ->update(self::ENDED + ['revoked_at' => now()]);
        }

        return $device;
    }

    public function revoke(Device $device): void
    {
        if ($device->token_id) {
            User::query()->find($device->user_id)?->tokens()->whereKey($device->token_id)->delete();
        }

        if ($device->session_id !== null) {
            $this->endSession($device);
        }

        $device->update(self::ENDED + ['revoked_at' => now()]);
    }

    /** A person who removes the browser in front of them stays signed in there. */
    private function endSession(Device $device): void
    {
        if (session()->getId() === $device->session_id) {
            return;
        }

        session()->getHandler()->destroy($device->session_id);
        User::query()->whereKey($device->user_id)->toBase()->update(['remember_token' => Str::random(60)]);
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
