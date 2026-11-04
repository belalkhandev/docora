<?php

declare(strict_types=1);

namespace App\Modules\Auth;

use App\Support\Modules\ModuleServiceProvider;

final class AuthServiceProvider extends ModuleServiceProvider
{
    protected function module(): string
    {
        return 'Auth';
    }
}
