<?php

declare(strict_types=1);

namespace App\Modules\Auth\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Doctor = 'doctor';
    case Assistant = 'assistant';
    case Patient = 'patient';
    case Organization = 'organization';

    public function homePath(): string
    {
        return match ($this) {
            self::Admin => '/admin',
            self::Doctor, self::Assistant => '/dashboard',
            self::Patient => '/',
            self::Organization => '/org',
        };
    }
}
