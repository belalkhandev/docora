<?php

namespace App\Modules\Admin;

use App\Modules\Admin\Console\CreateReviewAccountsCommand;
use App\Support\Modules\ModuleServiceProvider;

final class AdminServiceProvider extends ModuleServiceProvider
{
    public function boot(): void
    {
        parent::boot();

        if ($this->app->runningInConsole()) {
            $this->commands([CreateReviewAccountsCommand::class]);
        }
    }

    protected function module(): string
    {
        return 'Admin';
    }
}
