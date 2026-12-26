<?php

namespace App\Modules\Prescriptions\Models;

use App\Modules\Desktop\Concerns\Syncable;
use Illuminate\Database\Eloquent\Model;

class RxDosageDefault extends Model
{
    use Syncable;

    protected $guarded = [];

    protected $casts = ['steps' => 'array'];
}
