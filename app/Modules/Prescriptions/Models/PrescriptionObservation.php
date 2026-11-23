<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Models;

use App\Modules\Prescriptions\Models\Catalog\Observation;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PrescriptionObservation extends PrescriptionRow
{
    protected $table = 'prescription_observations';

    public function observation(): BelongsTo
    {
        return $this->belongsTo(Observation::class);
    }
}
