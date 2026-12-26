<?php

namespace App\Modules\Prescriptions\Models;

use App\Modules\Appointments\Models\Appointment;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Desktop\Concerns\Syncable;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Prescriptions\Enums\RxStatus;
use App\Modules\Prescriptions\Services\PrescriptionComposer;
use App\Modules\Prescriptions\Support\FollowUpDate;
use App\Modules\Prescriptions\Support\PrescriptionRef;
use App\Modules\Prescriptions\Support\RxDefaults;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

class Prescription extends Model
{
    use SoftDeletes, Syncable;

    protected $guarded = [];

    protected $casts = [
        'status' => RxStatus::class,
        'date' => 'date:Y-m-d',
        'finalized_at' => 'datetime',
        'follow_up_date' => 'date:Y-m-d',
        'follow_up_reminded_at' => 'datetime',
        'submitted_at' => 'datetime',
    ];

    private ?array $pendingContent = null;

    protected static function booted(): void
    {
        static::creating(function (self $prescription): void {
            $prescription->setAttribute('ref', PrescriptionRef::keepOrUnused($prescription->getAttribute('ref')));
        });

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

    public function historyConditions(): HasMany
    {
        return $this->hasMany(RxHistoryCondition::class)->orderBy('position');
    }

    public function historyMedications(): HasMany
    {
        return $this->hasMany(RxHistoryMedication::class)->orderBy('position');
    }

    public function historyInvestigations(): HasMany
    {
        return $this->hasMany(RxHistoryInvestigation::class)->orderBy('position');
    }

    public function historyFamily(): HasMany
    {
        return $this->hasMany(RxHistoryFamily::class)->orderBy('position');
    }

    public function historyLifestyles(): HasMany
    {
        return $this->hasMany(RxHistoryLifestyle::class)->orderBy('position');
    }

    public function historySurgeries(): HasMany
    {
        return $this->hasMany(RxHistorySurgery::class)->orderBy('position');
    }

    public function historyAllergies(): HasMany
    {
        return $this->hasMany(RxHistoryAllergy::class)->orderBy('position');
    }

    public function customItems(): HasMany
    {
        return $this->hasMany(PrescriptionCustomItem::class)->orderBy('position');
    }

    public function medicines(): HasMany
    {
        return $this->hasMany(PrescriptionMedicine::class)->orderBy('position');
    }

    public function vitals(): HasOne
    {
        return $this->hasOne(PrescriptionVital::class);
    }

    public function bodyMetrics(): HasOne
    {
        return $this->hasOne(PrescriptionBodyMetric::class);
    }

    public function historyGynecology(): HasOne
    {
        return $this->hasOne(RxHistoryGynecology::class);
    }

    public function examGynae(): HasOne
    {
        return $this->hasOne(RxExamGynae::class);
    }

    public function examBreasts(): HasMany
    {
        return $this->hasMany(RxExamBreast::class);
    }

    public function referrals(): HasMany
    {
        return $this->hasMany(PrescriptionReferral::class)->orderBy('position');
    }

    public function specialNote(): HasOne
    {
        return $this->hasOne(PrescriptionSpecialNote::class);
    }

    public function observations(): HasMany
    {
        return $this->hasMany(PrescriptionObservation::class)->orderBy('position');
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function verifyUrl(): string
    {
        return route('prescriptions.verify', $this->getAttribute('uuid'));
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

    public function patientRecord(): Patient
    {
        return $this->patient->forDoctor($this->doctor_id);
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
