<?php

namespace App\Modules\Media;

use App\Support\Modules\ModuleServiceProvider;

final class MediaServiceProvider extends ModuleServiceProvider
{
    protected function module(): string
    {
        return 'Media';
    }
}
