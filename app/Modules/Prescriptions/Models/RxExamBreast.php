<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Models;

use App\Modules\Prescriptions\Models\Catalog\ExamFinding;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RxExamBreast extends PrescriptionRow
{
    protected $table = 'rx_exam_breast';

    protected $casts = ['lump' => 'boolean', 'lump_uoq' => 'boolean', 'lump_loq' => 'boolean', 'lump_uiq' => 'boolean', 'lump_liq' => 'boolean', 'nipple_retraction' => 'boolean', 'nipple_erosion' => 'boolean', 'nipple_crack' => 'boolean', 'nipple_discoloration' => 'boolean', 'node_pectoral' => 'boolean', 'node_medial' => 'boolean', 'node_lateral' => 'boolean', 'node_apical' => 'boolean'];

    public function margin(): BelongsTo
    {
        return $this->belongsTo(ExamFinding::class, 'margin_id');
    }

    public function temperature(): BelongsTo
    {
        return $this->belongsTo(ExamFinding::class, 'temperature_id');
    }

    public function skin(): BelongsTo
    {
        return $this->belongsTo(ExamFinding::class, 'skin_id');
    }

    public function consistency(): BelongsTo
    {
        return $this->belongsTo(ExamFinding::class, 'consistency_id');
    }

    public function mobility(): BelongsTo
    {
        return $this->belongsTo(ExamFinding::class, 'mobility_id');
    }

    public function nippleOther(): BelongsTo
    {
        return $this->belongsTo(ExamFinding::class, 'nipple_other_id');
    }

    public function lymphOther(): BelongsTo
    {
        return $this->belongsTo(ExamFinding::class, 'lymph_other_id');
    }
}
