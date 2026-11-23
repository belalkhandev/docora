<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Models;

use App\Modules\Prescriptions\Models\Catalog\ExamFinding;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RxExamGynae extends PrescriptionRow
{
    protected $table = 'rx_exam_gynae';

    public function presentation(): BelongsTo
    {
        return $this->belongsTo(ExamFinding::class, 'presentation_id');
    }

    public function cervix(): BelongsTo
    {
        return $this->belongsTo(ExamFinding::class, 'cervix_id');
    }

    public function membrane(): BelongsTo
    {
        return $this->belongsTo(ExamFinding::class, 'membrane_id');
    }

    public function speculumCervix(): BelongsTo
    {
        return $this->belongsTo(ExamFinding::class, 'speculum_cervix_id');
    }

    public function fornices(): BelongsTo
    {
        return $this->belongsTo(ExamFinding::class, 'fornices_id');
    }
}
