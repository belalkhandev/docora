<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Models;

use App\Modules\Appointments\Models\Appointment;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Desktop\Concerns\Syncable;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Prescriptions\Enums\RxStatus;
use App\Modules\Prescriptions\Services\PrescriptionComposer;
use App\Modules\Prescriptions\Support\FollowUpDate;
use App\Modules\Prescriptions\Support\RxDefaults;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Prescription extends Model
{
    use Syncable;

    protected $guarded = [];

    protected $casts = [
        'status' => RxStatus::class,
        'date' => 'date:Y-m-d',
        'finalized_at' => 'datetime',
        'follow_up_date' => 'date:Y-m-d',
        'follow_up_reminded_at' => 'datetime',
    ];

    private ?array $pendingContent = null;

    protected static function booted(): void
    {
        static::saving(function (self $prescription): void {
            if ($prescription->pendingContent === null) {
                return;
            }

            $date = FollowUpDate::resolve($prescription->pendingContent, $prescription->date->toDateString());

            if ($date !== $prescription->follow_up_date?->toDateString()) {
                $prescription->follow_up_date = $date === null ? null : Carbon::parse($date);
                $prescription->follow_up_reminded_at = null;
            }
        });

        static::saved(function (self $prescription): void {
            if ($prescription->pendingContent === null) {
                return;
            }

            $content = $prescription->pendingContent;
            $prescription->pendingContent = null;

            app(PrescriptionComposer::class)->store($prescription, $content);
        });
    }

    protected function content(): Attribute
    {
        return Attribute::make(
            get: fn (): array => $this->pendingContent
                ?? ($this->exists ? app(PrescriptionComposer::class)->assemble($this) : RxDefaults::content()),
            set: function (array $value): array {
                $this->pendingContent = RxDefaults::normalize($value);

                return [];
            },
        );
    }

    public function complaints(): HasMany
    {
        return $this->hasMany(PrescriptionComplaint::class)->orderBy('position');
    }

    public function diagnoses(): HasMany
    {
        return $this->hasMany(PrescriptionDiagnosis::class)->orderBy('position');
    }

    public function investigations(): HasMany
    {
        return $this->hasMany(PrescriptionInvestigation::class)->orderBy('position');
    }

    public function examinations(): HasMany
    {
        return $this->hasMany(PrescriptionExamination::class)->orderBy('position');
    }

    public function advices(): HasMany
    {
        return $this->hasMany(PrescriptionAdvice::class)->orderBy('position');
    }

    public function followUpAdvices(): HasMany
    {
        return $this->hasMany(PrescriptionFollowUpAdvice::class)->orderBy('position');
    }

    public function historyItems(): HasMany
    {
        return $this->hasMany(PrescriptionHistoryItem::class)->orderBy('position');
    }

    public function customItems(): HasMany
    {
        return $this->hasMany(PrescriptionCustomItem::class)->orderBy('position');
    }

    public function medicines(): HasMany
    {
        return $this->hasMany(PrescriptionMedicine::class)->orderBy('position');
    }

    public function vitals(): HasMany
    {
        return $this->hasMany(PrescriptionVital::class);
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
