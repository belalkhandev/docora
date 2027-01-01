<?php

namespace App\Modules\Organizations\Models;

use App\Modules\Organizations\Enums\LabDepartment;
use App\Modules\Organizations\Enums\LabReportKind;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A test an organization offers, with its price. */
class LabTest extends Model
{
    protected $guarded = [];

    protected $casts = [
        'price' => 'float',
        'is_active' => 'boolean',
        'department' => LabDepartment::class,
        'report_kind' => LabReportKind::class,
        'report_hours' => 'integer',
    ];

    /** @return HasMany<LabTestParameter, $this> */
    public function parameters(): HasMany
    {
        return $this->hasMany(LabTestParameter::class)->orderBy('position')->orderBy('id');
    }

    /** @return BelongsToMany<LabAccessory, $this> */
    public function accessories(): BelongsToMany
    {
        return $this->belongsToMany(LabAccessory::class);
    }
}
