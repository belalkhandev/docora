<?php

namespace App\Modules\Desktop\Models;

use App\Modules\Auth\Models\User;
use App\Modules\Doctors\Models\Doctor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Device extends Model
{
    /** A browser has no token of its own. It uses the person's sign-in and names itself with this header. */
    public const string HEADER = 'X-Docora-Device';

    protected $guarded = [];

    protected $hidden = ['session_id'];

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

    /** @param  Builder<Device>  $query */
    public function scopeOfBrowser(Builder $query, User $user, string $uid): void
    {
        $query->where('user_id', $user->id)->where('uid', $uid)->whereNotNull('session_id')->whereNull('revoked_at');
    }

    public function isRevoked(): bool
    {
        return $this->revoked_at !== null;
    }
}
