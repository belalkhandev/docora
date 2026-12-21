<?php

namespace App\Modules\Prescriptions\Models;

use Illuminate\Database\Eloquent\Model;

class RxDosageDefault extends Model
{
    protected $guarded = [];

    protected $casts = ['steps' => 'array'];
}
