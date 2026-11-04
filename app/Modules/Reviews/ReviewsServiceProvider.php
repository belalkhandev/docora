<?php

declare(strict_types=1);

namespace App\Modules\Reviews;

use App\Support\Modules\ModuleServiceProvider;

final class ReviewsServiceProvider extends ModuleServiceProvider
{
    protected function module(): string
    {
        return 'Reviews';
    }
}
