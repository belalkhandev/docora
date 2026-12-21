<?php

namespace App\Modules\Reviews;

use App\Support\Modules\ModuleServiceProvider;

final class ReviewsServiceProvider extends ModuleServiceProvider
{
    protected function module(): string
    {
        return 'Reviews';
    }
}
