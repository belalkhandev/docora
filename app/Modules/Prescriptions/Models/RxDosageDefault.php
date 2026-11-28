<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Models;

use Illuminate\Database\Eloquent\Model;

class RxDosageDefault extends Model
{
    protected $guarded = [];

    protected $casts = ['steps' => 'array'];
}
