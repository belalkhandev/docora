<?php

declare(strict_types=1);

namespace App\Modules\Auth\Data;

use App\Modules\Auth\Enums\UserRole;
use App\Modules\Auth\Models\User;
use Spatie\LaravelData\Data;

final class AuthUserData extends Data
{
    public function __construct(
        public int $id,
        public string $name,
        public string $email,
        public ?string $phone,
        public UserRole $role,
        public bool $contacts_verified = true,
    ) {}

    public static function fromModel(User $user): self
    {
        return new self($user->id, $user->name, $user->email, $user->phone, $user->role, $user->hasVerifiedContacts());
    }
}
