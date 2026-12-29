<?php

namespace App\Modules\Claims;

use App\Support\Modules\ModuleServiceProvider;

final class ClaimsServiceProvider extends ModuleServiceProvider
{
    protected function module(): string
    {
        return 'Claims';
    }
}
