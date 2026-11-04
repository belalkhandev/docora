<?php

declare(strict_types=1);

namespace App\Modules\Auth\Services;

use App\Modules\Auth\Actions\RegisterUserAction;
use App\Modules\Auth\Actions\VerifyCredentialsAction;
use App\Modules\Auth\Data\AuthUserData;
use App\Modules\Auth\Data\LoginData;
use App\Modules\Auth\Data\RegisterData;
use App\Modules\Auth\Data\TokenData;
use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use Illuminate\Support\Facades\Auth;

final readonly class AuthService
{
    public function __construct(
        private VerifyCredentialsAction $verify,
        private RegisterUserAction $register,
    ) {}

    public function loginWeb(LoginData $data): User
    {
        $user = $this->verify->handle($data);

        $this->signIn($user, $data->remember);

        return $user;
    }

    public function signIn(User $user, bool $remember = false): void
    {
        Auth::guard('web')->login($user, $remember);

        session()->regenerate();
    }

    public function logoutWeb(): void
    {
        Auth::guard('web')->logout();

        session()->invalidate();
        session()->regenerateToken();
    }

    public function loginApi(LoginData $data): TokenData
    {
        return $this->issueToken($this->verify->handle($data), $data->device_name);
    }

    public function registerApi(RegisterData $data): TokenData
    {
        return $this->issueToken($this->register->handle($data, UserRole::Patient), $data->device_name);
    }

    public function logoutApi(User $user): void
    {
        $user->currentAccessToken()->delete();
    }

    public function issueToken(User $user, ?string $device = null): TokenData
    {
        return new TokenData(
            token: $user->createToken($device ?? 'mobile')->plainTextToken,
            user: AuthUserData::fromModel($user),
        );
    }
}
