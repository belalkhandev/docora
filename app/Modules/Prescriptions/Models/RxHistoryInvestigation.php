<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Models;

use App\Modules\Prescriptions\Models\Catalog\Investigation;
use App\Modules\Prescriptions\Models\Catalog\Unit;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RxHistoryInvestigation extends PrescriptionRow
{
    protected $table = 'rx_history_investigations';

    protected $casts = ['performed_on' => 'date:Y-m-d'];

    public function investigation(): BelongsTo
    {
        return $this->belongsTo(Investigation::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }
}
