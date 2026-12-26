<?php

namespace App\Modules\Desktop\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;

/** One change a device sent and the server saved, so sending it again does not save it twice. */
class SyncReceipt extends Model
{
    use MassPrunable;

    public const UPDATED_AT = null;

    private const int KEEP_DAYS = 90;

    protected $guarded = [];

    protected $casts = ['version' => 'integer'];

    public function prunable(): Builder
    {
        return static::query()->where('created_at', '<', now()->subDays(self::KEEP_DAYS));
    }
}
