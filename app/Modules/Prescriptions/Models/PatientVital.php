<?php

namespace App\Modules\Prescriptions\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PatientVital extends Model
{
    use SoftDeletes;

    protected $guarded = [];
}
