<?php

declare(strict_types=1);

namespace App\Modules\Appointments;

use App\Modules\Appointments\Console\SendAppointmentRemindersCommand;
use App\Support\Modules\ModuleServiceProvider;

final class AppointmentsServiceProvider extends ModuleServiceProvider
{
    protected function module(): string
    {
        return 'Appointments';
    }

    public function boot(): void
    {
        parent::boot();

        if ($this->app->runningInConsole()) {
            $this->commands([SendAppointmentRemindersCommand::class]);
        }
    }
}
