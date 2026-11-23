<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Models;

use App\Modules\Prescriptions\Models\Catalog\Frequency;
use App\Modules\Prescriptions\Models\Catalog\Instruction;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RxHistoryMedication extends PrescriptionRow
{
    protected $table = 'rx_history_medications';

    public function drug(): BelongsTo
    {
        return $this->belongsTo(Drug::class);
    }

    public function frequency(): BelongsTo
    {
        return $this->belongsTo(Frequency::class);
    }

    public function instruction(): BelongsTo
    {
        return $this->belongsTo(Instruction::class);
    }
}
