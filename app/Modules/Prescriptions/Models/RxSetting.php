<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Models;

use App\Modules\Desktop\Concerns\Syncable;
use Illuminate\Database\Eloquent\Model;

class RxSetting extends Model
{
    use Syncable;

    protected $guarded = [];

    protected $casts = [
        'layout' => 'array',
        'print' => 'array',
        'presets' => 'array',
    ];
}
