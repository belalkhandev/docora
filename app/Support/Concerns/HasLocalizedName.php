<?php

declare(strict_types=1);

namespace App\Support\Concerns;

trait HasLocalizedName
{
    public function localizedName(): string
    {
        return app()->getLocale() === 'bn' && $this->name_bn ? $this->name_bn : $this->name;
    }
}
