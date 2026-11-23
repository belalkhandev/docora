<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Models;

use App\Modules\Prescriptions\Models\Catalog\Investigation;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PrescriptionInvestigation extends PrescriptionRow
{
    protected $table = 'prescription_investigations';

    public function investigation(): BelongsTo
    {
        return $this->belongsTo(Investigation::class);
    }
}
