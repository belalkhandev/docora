<?php

declare(strict_types=1);

namespace App\Modules\Admin;

use App\Support\Modules\ModuleServiceProvider;

final class AdminServiceProvider extends ModuleServiceProvider
{
    protected function module(): string
    {
        return 'Admin';
    }
}
