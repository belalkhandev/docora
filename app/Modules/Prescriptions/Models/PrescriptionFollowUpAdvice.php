<?php

namespace App\Modules\Prescriptions\Models;

use App\Modules\Prescriptions\Models\Catalog\Advice;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PrescriptionFollowUpAdvice extends PrescriptionRow
{
    protected $table = 'prescription_follow_up_advices';

    public function advice(): BelongsTo
    {
        return $this->belongsTo(Advice::class);
    }
}
