<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Drug extends Model
{
    protected $guarded = [];

    protected $casts = ['classes' => 'array', 'is_sanitized' => 'boolean'];

    public function scopeVisibleTo(Builder $query, int $doctorId): Builder
    {
        return $query->where(fn (Builder $inner) => $inner->whereNull('doctor_id')->orWhere('doctor_id', $doctorId));
    }

    public function isCustom(): bool
    {
        return $this->doctor_id !== null;
    }
}
