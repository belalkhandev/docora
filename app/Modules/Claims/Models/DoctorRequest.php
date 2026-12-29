<?php

namespace App\Modules\Claims\Models;

use App\Modules\Claims\Enums\RequestKind;
use App\Modules\Claims\Enums\RequestStatus;
use App\Modules\Doctors\Models\Doctor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DoctorRequest extends Model
{
    protected $guarded = [];

    protected $casts = [
        'kind' => RequestKind::class,
        'status' => RequestStatus::class,
        'reviewed_at' => 'datetime',
    ];

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }
}
