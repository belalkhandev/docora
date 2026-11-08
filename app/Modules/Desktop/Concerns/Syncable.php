<?php

declare(strict_types=1);

namespace App\Modules\Desktop\Concerns;

use App\Modules\Desktop\Services\SyncRecorder;
use Illuminate\Support\Str;

trait Syncable
{
    protected static function bootSyncable(): void
    {
        static::creating(function ($model): void {
            $model->uuid ??= (string) Str::uuid();
        });

        static::saved(function ($model): void {
            if ($model->wasRecentlyCreated || $model->wasChanged()) {
                app(SyncRecorder::class)->upserted($model);
            }
        });

        static::deleted(function ($model): void {
            app(SyncRecorder::class)->deleted($model);
        });
    }
}
