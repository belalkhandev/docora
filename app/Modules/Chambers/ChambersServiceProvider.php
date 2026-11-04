<?php

declare(strict_types=1);

namespace App\Modules\Chambers;

use App\Support\Modules\ModuleServiceProvider;

final class ChambersServiceProvider extends ModuleServiceProvider
{
    protected function module(): string
    {
        return 'Chambers';
    }
}
