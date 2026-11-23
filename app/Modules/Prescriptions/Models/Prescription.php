<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Models;

use App\Modules\Appointments\Models\Appointment;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Desktop\Concerns\Syncable;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Prescriptions\Enums\RxStatus;
use App\Modules\Prescriptions\Support\FollowUpDate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class Prescription extends Model
{
    use Syncable;

    protected $guarded = [];

    protected $casts = [
        'content' => 'array',
        'status' => RxStatus::class,
        'date' => 'date:Y-m-d',
        'finalized_at' => 'datetime',
        'follow_up_date' => 'date:Y-m-d',
        'follow_up_reminded_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $prescription): void {
            $date = FollowUpDate::resolve($prescription->content, $prescription->date->toDateString());

            if ($date !== $prescription->follow_up_date?->toDateString()) {
                $prescription->follow_up_date = $date === null ? null : Carbon::parse($date);
                $prescription->follow_up_reminded_at = null;
            }
        });
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function isLocked(): bool
    {
        return $this->status === RxStatus::Finalized
            && $this->finalized_at !== null
            && $this->finalized_at->lt(now()->startOfDay());
    }

    public function followUpOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'follow_up_of_id');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function chamber(): BelongsTo
    {
        return $this->belongsTo(Chamber::class);
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }
}
