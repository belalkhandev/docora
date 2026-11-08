<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Models;

use App\Modules\Desktop\Concerns\Syncable;
use Illuminate\Database\Eloquent\Model;

class RxTemplate extends Model
{
    use Syncable;

    protected $guarded = [];

    protected $casts = ['content' => 'array'];
}
