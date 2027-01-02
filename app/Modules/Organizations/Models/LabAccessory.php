<?php

namespace App\Modules\Organizations\Models;

use Illuminate\Database\Eloquent\Model;

class LabAccessory extends Model
{
    protected $guarded = [];

    protected $casts = ['price' => 'float', 'is_active' => 'boolean'];
}
