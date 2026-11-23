<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Models;

use App\Modules\Prescriptions\Models\Catalog\Complaint;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PrescriptionComplaint extends PrescriptionRow
{
    protected $table = 'prescription_complaints';

    public function complaint(): BelongsTo
    {
        return $this->belongsTo(Complaint::class);
    }
}
