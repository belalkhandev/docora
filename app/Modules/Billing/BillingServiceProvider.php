<?php

declare(strict_types=1);

namespace App\Modules\Billing;

use App\Modules\Billing\Console\ExpireSubscriptionsCommand;
use App\Support\Modules\ModuleServiceProvider;

final class BillingServiceProvider extends ModuleServiceProvider
{
    protected function module(): string
    {
        return 'Billing';
    }

    public function boot(): void
    {
        parent::boot();

        if ($this->app->runningInConsole()) {
            $this->commands([ExpireSubscriptionsCommand::class]);
        }
    }
}
