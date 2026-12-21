<?php

declare(strict_types=1);

namespace App\Modules\Appointments\Models;

use App\Modules\Appointments\Database\Factories\AppointmentFactory;
use App\Modules\Appointments\Enums\AppointmentStatus;
use App\Modules\Appointments\Enums\VisitType;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Desktop\Concerns\Syncable;
use App\Modules\Doctors\Models\Doctor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Appointment extends Model
{
    use HasFactory;
    use Syncable;

    protected $guarded = [];

    protected $attributes = ['visit_type' => 'new'];

    protected $casts = [
        'visit_type' => VisitType::class,
        'date' => 'date:Y-m-d',
        'patient_dob' => 'date:Y-m-d',
        'patient_weight' => 'float',
        'patient_height' => 'float',
        'status' => AppointmentStatus::class,
        'called_at' => 'datetime',
    ];

    protected static function newFactory(): AppointmentFactory
    {
        return AppointmentFactory::new();
    }

    public function scopeQueueable(Builder $query, int $chamberId, string $date): void
    {
        $query
            ->where('chamber_id', $chamberId)
            ->where('date', $date)
            ->whereNotNull('serial')
            ->whereIn('status', [AppointmentStatus::Confirmed->value, AppointmentStatus::Completed->value]);
    }

    /** The serial as people read it: 5 for a regular visit, R-5 for a follow-up or report. */
    public function serialLabel(): int|string|null
    {
        return $this->visit_type->serialLabel($this->serial === null ? null : (int) $this->serial);
    }

    public function followUpOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'follow_up_of_id');
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function chamber(): BelongsTo
    {
        return $this->belongsTo(Chamber::class);
    }
}
