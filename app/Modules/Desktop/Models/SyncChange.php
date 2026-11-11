<?php

declare(strict_types=1);

namespace App\Modules\Desktop\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class SyncChange extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = [];

    public function syncable(): MorphTo
    {
        return $this->morphTo();
    }
}
