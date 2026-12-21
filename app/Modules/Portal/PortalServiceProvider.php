<?php

namespace App\Modules\Portal;

use App\Support\Modules\ModuleServiceProvider;

final class PortalServiceProvider extends ModuleServiceProvider
{
    protected function module(): string
    {
        return 'Portal';
    }
}
