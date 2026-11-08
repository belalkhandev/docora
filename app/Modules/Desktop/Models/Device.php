<?php

declare(strict_types=1);

namespace App\Modules\Desktop\Models;

use App\Modules\Auth\Models\User;
use App\Modules\Doctors\Models\Doctor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Device extends Model
{
    protected $guarded = [];

    protected $casts = [
        'pending' => 'array',
        'cursor' => 'integer',
        'failed_count' => 'integer',
        'last_seen_at' => 'datetime',
        'last_pulled_at' => 'datetime',
        'last_pushed_at' => 'datetime',
        'last_synced_at' => 'datetime',
        'revoked_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    public function isRevoked(): bool
    {
        return $this->revoked_at !== null;
    }
}
