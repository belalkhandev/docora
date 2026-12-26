<?php

namespace App\Modules\Portal\Models;

use Illuminate\Database\Eloquent\Model;

/** One phone that is signed in to the app with a patient's mobile number. */
class PatientSession extends Model
{
    protected $guarded = [];

    protected $hidden = ['token_hash'];

    protected $casts = ['last_used_at' => 'datetime'];
}
