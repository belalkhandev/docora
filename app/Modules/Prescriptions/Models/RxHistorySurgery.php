<?php

namespace App\Modules\Prescriptions\Models;

use App\Modules\Prescriptions\Models\Catalog\Surgery;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RxHistorySurgery extends PrescriptionRow
{
    protected $table = 'rx_history_surgeries';

    protected $casts = ['performed_on' => 'date:Y-m-d'];

    public function surgery(): BelongsTo
    {
        return $this->belongsTo(Surgery::class);
    }
}
