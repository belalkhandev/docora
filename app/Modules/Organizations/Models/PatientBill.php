<?php

namespace App\Modules\Organizations\Models;

use App\Modules\Appointments\Models\Appointment;
use App\Modules\Auth\Models\User;
use App\Modules\Desktop\Services\SyncRecorder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * What a patient owes an organization. Its lines never change once made: a wrong bill is cancelled and made again, and
 * money given back is a refund next to the payment it returns.
 */
class PatientBill extends Model
{
    protected $guarded = [];

    protected $casts = [
        'subtotal' => 'float',
        'discount' => 'float',
        'total' => 'float',
        'paid' => 'float',
        'refunded' => 'float',
        'cancelled_at' => 'datetime',
        'delivery_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saved(function (PatientBill $bill): void {
            if ($bill->wasRecentlyCreated || $bill->wasChanged()) {
                app(SyncRecorder::class)->bill($bill);
            }
        });
    }

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /** @return BelongsTo<Appointment, $this> */
    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    /** @return HasMany<PatientBillItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(PatientBillItem::class);
    }

    /** @return HasMany<LabOrder, $this> */
    public function labOrders(): HasMany
    {
        return $this->hasMany(LabOrder::class);
    }

    /** @return HasMany<PatientBillPayment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(PatientBillPayment::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return BelongsTo<User, $this> */
    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    /** @param  Builder<PatientBill>  $query */
    public function scopeUnpaid(Builder $query): void
    {
        $query->whereNull('cancelled_at')->whereColumn('paid', '<', 'total');
    }

    /**
     * Bills whose patient, phone or number fits what someone typed.
     *
     * @param  Builder<PatientBill>  $query
     */
    public function scopeMatching(Builder $query, string $pattern): void
    {
        $query->where(fn (Builder $inner) => $inner
            ->whereAny(['patient_name', 'patient_phone', 'temporary_number'], 'like', $pattern)
            ->when(preg_match('/^(?:b-?)?0*(\d{1,9})$/i', trim($pattern, '%'), $match) === 1, fn (Builder $number) => $number->orWhere('sequence', (int) $match[1])));
    }

    public function number(): string
    {
        return sprintf('B-%05d', $this->sequence);
    }

    /** A refund returns money for something not delivered, so it does not make the patient owe it again. */
    public function due(): float
    {
        return $this->cancelled_at === null ? round($this->total - $this->paid, 2) : 0.0;
    }

    /** Money the organization still holds for this bill. */
    public function held(): float
    {
        return round($this->paid - $this->refunded, 2);
    }

    public function state(): string
    {
        return match (true) {
            $this->cancelled_at !== null => 'cancelled',
            $this->due() > 0 => 'due',
            default => 'paid',
        };
    }
}
