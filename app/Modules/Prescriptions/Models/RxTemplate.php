<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Models;

use Illuminate\Database\Eloquent\Model;

class RxTemplate extends Model
{
    protected $guarded = [];

    protected $casts = ['content' => 'array'];
}
