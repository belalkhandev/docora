<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Models;

use App\Modules\Prescriptions\Models\Catalog\Diagnosis;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RxHistoryFamily extends PrescriptionRow
{
    protected $table = 'rx_history_family';

    public function diagnosis(): BelongsTo
    {
        return $this->belongsTo(Diagnosis::class);
    }
}
