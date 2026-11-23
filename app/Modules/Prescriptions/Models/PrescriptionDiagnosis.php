<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Models;

use App\Modules\Prescriptions\Models\Catalog\Diagnosis;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PrescriptionDiagnosis extends PrescriptionRow
{
    protected $table = 'prescription_diagnoses';

    public function diagnosis(): BelongsTo
    {
        return $this->belongsTo(Diagnosis::class);
    }
}
