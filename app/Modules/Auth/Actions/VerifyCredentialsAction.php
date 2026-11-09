<?php

declare(strict_types=1);

namespace App\Modules\Auth\Actions;

use App\Modules\Auth\Data\LoginData;
use App\Modules\Auth\Models\User;
use App\Modules\Auth\Support\PhoneNumber;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

final class VerifyCredentialsAction
{
    private static ?string $placeholderHash = null;

    public function handle(LoginData $data): User
    {
        $user = $this->find($data->email);

        $valid = Hash::check($data->password, $user instanceof User ? $user->password : self::placeholderHash());

        if ($user === null || ! $valid || ! $user->is_active) {
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        return $user;
    }

    private function find(string $login): ?User
    {
        $login = trim($login);

        return str_contains($login, '@')
            ? User::query()->where('email', $login)->first()
            : User::query()->whereIn('phone', PhoneNumber::variants($login))->first();
    }

    private static function placeholderHash(): string
    {
        return self::$placeholderHash ??= Hash::make('placeholder');
    }
}
