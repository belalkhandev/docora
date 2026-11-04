<?php

declare(strict_types=1);

namespace App\Modules\Dashboard;

use App\Support\Modules\ModuleServiceProvider;

final class DashboardServiceProvider extends ModuleServiceProvider
{
    protected function module(): string
    {
        return 'Dashboard';
    }
}
