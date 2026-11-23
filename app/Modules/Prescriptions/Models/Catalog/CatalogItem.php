<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Models\Catalog;

use App\Modules\Prescriptions\Support\Label;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

abstract class CatalogItem extends Model
{
    protected $guarded = [];

    protected $casts = ['is_sanitized' => 'boolean'];

    public function label(string $locale = 'en'): string
    {
        return Label::pick($this->en, $this->bn, $locale);
    }

    public function scopeVisibleTo(Builder $query, int $doctorId): Builder
    {
        return $query->where(fn (Builder $inner) => $inner->whereNull('doctor_id')->orWhere('doctor_id', $doctorId));
    }
}
