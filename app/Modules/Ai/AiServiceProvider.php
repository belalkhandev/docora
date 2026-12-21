<?php

namespace App\Modules\Ai;

use App\Support\Modules\ModuleServiceProvider;

final class AiServiceProvider extends ModuleServiceProvider
{
    protected function module(): string
    {
        return 'Ai';
    }
}
