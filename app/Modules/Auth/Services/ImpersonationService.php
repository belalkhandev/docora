<?php

declare(strict_types=1);

namespace App\Modules\Auth\Services;

use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use Illuminate\Support\Facades\Log;

final readonly class ImpersonationService
{
    public const string SESSION_KEY = 'impersonator_id';

    public function __construct(private AuthService $auth) {}

    public function active(): bool
    {
        return session()->has(self::SESSION_KEY);
    }

    public function impersonator(): ?User
    {
        $id = session(self::SESSION_KEY);

        return $id ? User::query()->find($id) : null;
    }

    public function start(User $admin, User $target): User
    {
        abort_unless($admin->hasRole(UserRole::Admin) && $admin->is_active, 403);
        abort_if($this->active(), 403, __('auth::messages.impersonation_active'));

        abort_if($target->is_active === false || $target->is($admin), 422, __('auth::messages.impersonation_unavailable'));

        $this->auth->signIn($target);
        session()->put(self::SESSION_KEY, $admin->id);

        Log::info('impersonation.started', ['admin_id' => $admin->id, 'user_id' => $target->id, 'role' => $target->role->value, 'ip' => request()->ip()]);

        return $target;
    }

    public function stop(): User
    {
        $admin = $this->impersonator();

        abort_if($admin === null, 403);

        $impersonated = request()->user();

        if (! $admin->hasRole(UserRole::Admin) || ! $admin->is_active) {
            $this->auth->logoutWeb();

            abort(403);
        }

        session()->forget(self::SESSION_KEY);
        $this->auth->signIn($admin);

        Log::info('impersonation.stopped', ['admin_id' => $admin->id, 'user_id' => $impersonated?->id, 'ip' => request()->ip()]);

        return $admin;
    }
}
