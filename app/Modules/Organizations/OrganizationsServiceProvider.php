<?php

declare(strict_types=1);

namespace App\Modules\Organizations;

use App\Support\Modules\ModuleServiceProvider;

final class OrganizationsServiceProvider extends ModuleServiceProvider
{
    protected function module(): string
    {
        return 'Organizations';
    }
}
