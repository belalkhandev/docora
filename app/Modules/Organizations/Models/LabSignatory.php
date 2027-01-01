<?php

namespace App\Modules\Organizations\Models;

use Illuminate\Database\Eloquent\Model;

class LabSignatory extends Model
{
    protected $guarded = [];

    protected $casts = ['is_active' => 'boolean'];
}
