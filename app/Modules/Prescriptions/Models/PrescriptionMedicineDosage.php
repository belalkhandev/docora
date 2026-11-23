<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Models;

use App\Modules\Prescriptions\Models\Catalog\Frequency;
use App\Modules\Prescriptions\Models\Catalog\Instruction;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PrescriptionMedicineDosage extends PrescriptionRow
{
    protected $table = 'prescription_medicine_dosages';

    public function frequency(): BelongsTo
    {
        return $this->belongsTo(Frequency::class);
    }

    public function instruction(): BelongsTo
    {
        return $this->belongsTo(Instruction::class);
    }
}
