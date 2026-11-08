<?php

declare(strict_types=1);

namespace App\Modules\Doctors\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DoctorTranslation extends Model
{
    protected $guarded = [];

    protected $casts = [
        'services' => 'array',
        'faqs' => 'array',
    ];

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }
}
