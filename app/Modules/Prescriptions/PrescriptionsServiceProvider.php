<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions;

use App\Modules\Prescriptions\Console\SendFollowUpRemindersCommand;
use App\Support\Modules\ModuleServiceProvider;

final class PrescriptionsServiceProvider extends ModuleServiceProvider
{
    protected function module(): string
    {
        return 'Prescriptions';
    }

    public function boot(): void
    {
        parent::boot();

        if ($this->app->runningInConsole()) {
            $this->commands([SendFollowUpRemindersCommand::class]);
        }
    }
}
