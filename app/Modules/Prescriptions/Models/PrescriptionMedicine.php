<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PrescriptionMedicine extends PrescriptionRow
{
    protected $table = 'prescription_medicines';

    public function drug(): BelongsTo
    {
        return $this->belongsTo(Drug::class);
    }

    public function dosages(): HasMany
    {
        return $this->hasMany(PrescriptionMedicineDosage::class)->orderBy('position');
    }
}
