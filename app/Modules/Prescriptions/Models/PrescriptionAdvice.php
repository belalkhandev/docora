<?php

namespace App\Modules\Prescriptions\Models;

use App\Modules\Prescriptions\Models\Catalog\Advice;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PrescriptionAdvice extends PrescriptionRow
{
    protected $table = 'prescription_advices';

    public function advice(): BelongsTo
    {
        return $this->belongsTo(Advice::class);
    }
}
