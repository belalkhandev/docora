<?php

namespace App\Modules\Sms;

use App\Modules\Sms\Console\CheckSmsCommand;
use App\Modules\Sms\Contracts\SmsGateway;
use App\Modules\Sms\Services\AlphaSmsGateway;
use App\Modules\Sms\Services\BulkSmsBdGateway;
use App\Modules\Sms\Services\CompareSmsGateway;
use App\Modules\Sms\Services\HttpSmsGateway;
use App\Modules\Sms\Services\LogSmsGateway;
use App\Support\Modules\ModuleServiceProvider;

final class SmsServiceProvider extends ModuleServiceProvider
{
    protected function module(): string
    {
        return 'Sms';
    }

    public function register(): void
    {
        $this->app->bind(SmsGateway::class, fn () => match (config('docora.sms.driver')) {
            'alpha' => new AlphaSmsGateway,
            'bulksmsbd' => new BulkSmsBdGateway,
            'compare' => new CompareSmsGateway([new AlphaSmsGateway, new BulkSmsBdGateway]),
            'http' => new HttpSmsGateway,
            default => new LogSmsGateway,
        });
    }

    public function boot(): void
    {
        parent::boot();

        if ($this->app->runningInConsole()) {
            $this->commands([CheckSmsCommand::class]);
        }
    }
}
