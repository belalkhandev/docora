<?php

declare(strict_types=1);

namespace App\Modules\Appointments;

use App\Support\Modules\ModuleServiceProvider;

final class AppointmentsServiceProvider extends ModuleServiceProvider
{
    protected function module(): string
    {
        return 'Appointments';
    }
}
