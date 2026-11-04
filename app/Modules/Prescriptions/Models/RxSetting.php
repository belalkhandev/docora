<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Models;

use Illuminate\Database\Eloquent\Model;

class RxSetting extends Model
{
    protected $guarded = [];

    protected $casts = [
        'layout' => 'array',
        'print' => 'array',
        'presets' => 'array',
    ];
}
