<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions;

use App\Support\Modules\ModuleServiceProvider;

final class PrescriptionsServiceProvider extends ModuleServiceProvider
{
    protected function module(): string
    {
        return 'Prescriptions';
    }
}
