<?php

namespace App\Modules\Assistants;

use App\Support\Modules\ModuleServiceProvider;

final class AssistantsServiceProvider extends ModuleServiceProvider
{
    protected function module(): string
    {
        return 'Assistants';
    }
}
