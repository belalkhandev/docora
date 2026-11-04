<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Models;

use Illuminate\Database\Eloquent\Model;

class DrugGeneric extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['classes' => 'array', 'sections' => 'array'];
}
