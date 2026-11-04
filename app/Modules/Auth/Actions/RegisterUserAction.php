<?php

declare(strict_types=1);

namespace App\Modules\Auth\Actions;

use App\Modules\Auth\Data\RegisterData;
use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use Illuminate\Auth\Events\Registered;

final class RegisterUserAction
{
    public function handle(RegisterData $data, UserRole $role): User
    {
        $user = User::query()->create([
            'name' => $data->name,
            'email' => $data->email,
            'phone' => $data->phone,
            'password' => $data->password,
            'role' => $role,
        ]);

        event(new Registered($user));

        return $user;
    }
}
