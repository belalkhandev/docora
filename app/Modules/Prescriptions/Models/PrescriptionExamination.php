<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Models;

use App\Modules\Prescriptions\Models\Catalog\Examination;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PrescriptionExamination extends PrescriptionRow
{
    protected $table = 'prescription_examinations';

    public function examination(): BelongsTo
    {
        return $this->belongsTo(Examination::class);
    }
}
