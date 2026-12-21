<?php

namespace App\Modules\Prescriptions\Models;

use Illuminate\Database\Eloquent\Model;

abstract class PrescriptionRow extends Model
{
    public $timestamps = false;

    protected $guarded = [];
}
