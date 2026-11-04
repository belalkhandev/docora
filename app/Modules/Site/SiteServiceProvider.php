<?php

declare(strict_types=1);

namespace App\Modules\Site;

use App\Support\Modules\ModuleServiceProvider;

final class SiteServiceProvider extends ModuleServiceProvider
{
    protected function module(): string
    {
        return 'Site';
    }
}
