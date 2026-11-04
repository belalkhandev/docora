<?php

declare(strict_types=1);

namespace App\Modules\Hospitals\Models;

use App\Modules\Catalog\Models\Area;
use App\Modules\Catalog\Models\City;
use App\Support\Concerns\HasLocalizedName;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Hospital extends Model
{
    use HasLocalizedName;

    protected $guarded = [];

    protected $casts = [
        'departments' => 'array',
        'featured' => 'boolean',
    ];

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function localizedAbout(): string
    {
        return app()->getLocale() === 'bn' && $this->about_bn ? $this->about_bn : $this->about;
    }
}
