<?php

declare(strict_types=1);

namespace App\Modules\Reviews\Models;

use App\Modules\Doctors\Models\Doctor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Review extends Model
{
    protected $guarded = [];

    protected $casts = [
        'verified' => 'boolean',
        'rating' => 'integer',
    ];

    public function scopePublished(Builder $query): void
    {
        $query->where('reviews.status', 'published');
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }
}
