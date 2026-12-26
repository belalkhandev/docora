<?php

namespace App\Modules\Organizations\Models;

use Illuminate\Database\Eloquent\Model;

/** A test an organization offers, with its price. */
class LabTest extends Model
{
    protected $guarded = [];

    protected $casts = ['price' => 'float', 'is_active' => 'boolean'];
}
