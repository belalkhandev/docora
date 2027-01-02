<?php

namespace App\Modules\Organizations\Models;

use App\Modules\Auth\Models\User;
use App\Modules\Organizations\Enums\LabDepartment;
use App\Modules\Organizations\Enums\LabReportKind;
use App\Modules\Organizations\Enums\LabReportStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LabReport extends Model
{
    protected $guarded = [];

    protected $casts = [
        'kind' => LabReportKind::class,
        'status' => LabReportStatus::class,
        'department' => LabDepartment::class,
        'version' => 'integer',
        'results' => 'array',
        'signatories' => 'array',
        'corrections' => 'array',
        'entered_at' => 'datetime',
        'released_at' => 'datetime',
    ];

    /** @return BelongsTo<LabOrder, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(LabOrder::class, 'lab_order_id');
    }

    /** @return BelongsTo<User, $this> */
    public function enteredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'entered_by');
    }

    /** @return BelongsTo<User, $this> */
    public function releasedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'released_by');
    }

    public function isReleased(): bool
    {
        return $this->status === LabReportStatus::Released;
    }
}
