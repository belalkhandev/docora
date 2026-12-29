<?php

namespace App\Modules\Auth\Services;

use App\Modules\Auth\Actions\VerifyCredentialsAction;
use App\Modules\Auth\Data\AuthUserData;
use App\Modules\Auth\Data\LoginData;
use App\Modules\Auth\Data\TokenData;
use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final readonly class AuthService
{
    public function __construct(private VerifyCredentialsAction $verify) {}

    public function loginWeb(LoginData $data, bool $asAdmin = false): User
    {
        $user = $this->verify->handle($data, $asAdmin);

        $this->signIn($user, $data->remember && ! $asAdmin);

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

    public function logoutEverywhere(User $user): void
    {
        $user->forceFill(['remember_token' => Str::random(60)])->save();
        $user->tokens()->delete();

        if (config('session.driver') === 'database') {
            DB::table(config('session.table'))->where('user_id', $user->id)->delete();
        }
    }

    public function loginApi(LoginData $data): TokenData
    {
        return $this->issueToken($this->verify->handle($data), $data->device_name);
    }

    /**
     * Where a freshly signed-in user should land next.
     */
    public function landingPath(User $user): string
    {
        return $user->hasRole(UserRole::Doctor) && ! $user->hasVerifiedContacts()
            ? locale_route('verification.show')
            : $user->role->homePath();
    }

    /**
     * Answers an API auth call. A same-site browser request (stateful Sanctum) gets a session
     * and a redirect target; any other client gets a bearer token.
     */
    public function respond(Request $request, User $user, int $status = 200, bool $remember = false, ?string $device = null): JsonResponse
    {
        if ($request->hasSession()) {
            $this->signIn($user, $remember);

            return response()->json(['data' => ['user' => AuthUserData::fromModel($user), 'redirect' => $this->landingPath($user)]], $status);
        }

        return response()->json(['data' => $this->issueToken($user, $device)], $status);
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
