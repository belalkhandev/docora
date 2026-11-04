<?php

declare(strict_types=1);

namespace App\Modules\Sms;

use App\Modules\Sms\Contracts\SmsGateway;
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
        $this->app->bind(SmsGateway::class, fn () => config('docora.sms.driver') === 'http'
            ? new HttpSmsGateway
            : new LogSmsGateway);
    }
}
