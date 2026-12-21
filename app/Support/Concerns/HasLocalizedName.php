<?php

namespace App\Support\Concerns;

trait HasLocalizedName
{
    public function localizedName(): string
    {
        return app()->getLocale() === 'bn' && $this->name_bn ? $this->name_bn : $this->name;
    }
}
