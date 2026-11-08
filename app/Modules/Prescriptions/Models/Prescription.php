<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Models;

use App\Modules\Appointments\Models\Appointment;
use App\Modules\Desktop\Concerns\Syncable;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Prescriptions\Enums\RxStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Prescription extends Model
{
    use Syncable;

    protected $guarded = [];

    protected $casts = [
        'content' => 'array',
        'status' => RxStatus::class,
        'date' => 'date:Y-m-d',
        'finalized_at' => 'datetime',
    ];

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }
}
