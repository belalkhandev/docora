<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Models;

use App\Support\Concerns\HasLocalizedName;
use Illuminate\Database\Eloquent\Model;

class Specialty extends Model
{
    use HasLocalizedName;

    protected $guarded = [];
}
