<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Models;

use App\Support\Concerns\HasLocalizedName;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class City extends Model
{
    use HasLocalizedName;

    protected $guarded = [];

    public function areas(): HasMany
    {
        return $this->hasMany(Area::class);
    }
}
