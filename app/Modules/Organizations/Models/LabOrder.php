<?php

namespace App\Modules\Organizations\Models;

use App\Modules\Organizations\Enums\LabOrderStatus;
use App\Modules\Organizations\Enums\LabReportKind;
use App\Modules\Organizations\Enums\LabReportStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** One billed lab test, from the sample to the report. A cancelled bill takes its tests, and their reports, out of sight. */
class LabOrder extends Model
{
    protected $guarded = [];

    protected $casts = [
        'status' => LabOrderStatus::class,
        'collected_at' => 'datetime',
        'ready_at' => 'datetime',
        'delivered_at' => 'datetime',
        'doctor_seen_at' => 'datetime',
    ];

    /** @return BelongsTo<PatientBill, $this> */
    public function bill(): BelongsTo
    {
        return $this->belongsTo(PatientBill::class, 'patient_bill_id');
    }

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /** @return BelongsTo<LabTest, $this> */
    public function labTest(): BelongsTo
    {
        return $this->belongsTo(LabTest::class);
    }

    /** @return HasOne<LabReport, $this> */
    public function report(): HasOne
    {
        return $this->hasOne(LabReport::class);
    }

    public function isTyped(): bool
    {
        return $this->report !== null || ($this->report_path === null && $this->labTest !== null && $this->labTest->report_kind !== LabReportKind::File);
    }

    /** @param  Builder<LabOrder>  $query */
    public function scopeLive(Builder $query): void
    {
        $query->whereHas('bill', fn (Builder $bill) => $bill->whereNull('cancelled_at'));
    }

    /** @param  Builder<LabOrder>  $query */
    public function scopeReported(Builder $query): void
    {
        $query->live()
            ->whereIn('status', [LabOrderStatus::Ready->value, LabOrderStatus::Delivered->value])
            ->where(fn (Builder $either) => $either->whereNotNull('report_path')->orWhereHas('report', fn (Builder $report) => $report->where('status', LabReportStatus::Released->value)));
    }
}
