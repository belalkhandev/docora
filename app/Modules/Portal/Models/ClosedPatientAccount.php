<?php

namespace App\Modules\Portal\Models;

use Illuminate\Database\Eloquent\Model;

/** A mobile number whose patient deleted the account. What is older than closed_at is not shown to it any more. */
class ClosedPatientAccount extends Model
{
    protected $guarded = [];

    protected $casts = ['closed_at' => 'datetime'];
}
