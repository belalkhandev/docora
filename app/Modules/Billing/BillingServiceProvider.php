<?php

namespace App\Modules\Billing;

use App\Modules\Billing\Console\CheckOnlinePaymentsCommand;
use App\Modules\Billing\Console\ExpireSubscriptionsCommand;
use App\Modules\Billing\Contracts\PaymentGateway;
use App\Modules\Billing\Services\EpsGateway;
use App\Support\Modules\ModuleServiceProvider;

final class BillingServiceProvider extends ModuleServiceProvider
{
    protected function module(): string
    {
        return 'Billing';
    }

    public function register(): void
    {
        parent::register();

        $this->app->bind(PaymentGateway::class, EpsGateway::class);
    }

    public function boot(): void
    {
        parent::boot();

        if ($this->app->runningInConsole()) {
            $this->commands([ExpireSubscriptionsCommand::class, CheckOnlinePaymentsCommand::class]);
        }
    }
}
