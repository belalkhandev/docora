<?php

namespace App\Modules\Site;

use App\Support\Modules\ModuleServiceProvider;

final class SiteServiceProvider extends ModuleServiceProvider
{
    protected function module(): string
    {
        return 'Site';
    }
}
