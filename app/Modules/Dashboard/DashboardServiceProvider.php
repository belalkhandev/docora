<?php

namespace App\Modules\Dashboard;

use App\Support\Modules\ModuleServiceProvider;

final class DashboardServiceProvider extends ModuleServiceProvider
{
    protected function module(): string
    {
        return 'Dashboard';
    }
}
