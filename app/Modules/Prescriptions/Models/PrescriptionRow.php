<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Models;

use Illuminate\Database\Eloquent\Model;

abstract class PrescriptionRow extends Model
{
    public $timestamps = false;

    protected $guarded = [];
}
