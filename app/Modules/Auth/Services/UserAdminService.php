<?php

namespace App\Modules\Auth\Services;

use App\Modules\Auth\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

final readonly class UserAdminService
{
    public function __construct(private AuthService $auth) {}

    public function paginate(?string $search, ?string $role, int $page, int $perPage = 25): LengthAwarePaginator
    {
        return User::query()
            ->when($role, fn ($query, string $value) => $query->where('role', $value))
            ->when($search, fn ($query, string $term) => $query->where(fn ($inner) => $inner
                ->where('name', 'like', "{$term}%")
                ->orWhere('email', 'like', "{$term}%")
                ->orWhere('phone', 'like', "{$term}%")))
            ->orderByDesc('id')
            ->paginate($perPage, ['id', 'name', 'email', 'phone', 'role', 'is_active', 'created_at'], 'page', $page);
    }

    public function setActive(User $actor, int $id, bool $active): void
    {
        if ($actor->id === $id && ! $active) {
            throw ValidationException::withMessages(['user' => 'You cannot deactivate your own account.']);
        }

        $user = User::query()->findOrFail($id);
        $user->update(['is_active' => $active]);

        if (! $active) {
            $this->auth->logoutEverywhere($user);
        }
    }
}
