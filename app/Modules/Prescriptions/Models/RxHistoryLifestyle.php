<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Models;

use App\Modules\Prescriptions\Models\Catalog\Lifestyle;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RxHistoryLifestyle extends PrescriptionRow
{
    protected $table = 'rx_history_lifestyles';

    public function lifestyle(): BelongsTo
    {
        return $this->belongsTo(Lifestyle::class);
    }
}
