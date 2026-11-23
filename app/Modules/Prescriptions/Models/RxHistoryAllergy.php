<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Models;

use App\Modules\Prescriptions\Models\Catalog\Allergy;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RxHistoryAllergy extends PrescriptionRow
{
    protected $table = 'rx_history_allergies';

    public function allergy(): BelongsTo
    {
        return $this->belongsTo(Allergy::class);
    }
}
