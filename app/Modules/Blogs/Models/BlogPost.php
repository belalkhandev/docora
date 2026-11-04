<?php

declare(strict_types=1);

namespace App\Modules\Blogs\Models;

use App\Modules\Doctors\Models\Doctor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BlogPost extends Model
{
    protected $guarded = [];

    protected $casts = ['published_at' => 'datetime'];

    public function scopePublished(Builder $query): void
    {
        $query->where('blog_posts.status', 'published');
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }
}
