<?php

namespace App\Modules\Claims\Services;

use App\Modules\Ai\Models\AppSetting;
use Illuminate\Support\Facades\Cache;

final class ClaimSettings
{
    private const string KEY = 'claims.enabled';

    public function enabled(): bool
    {
        return (bool) Cache::rememberForever(self::KEY, fn (): int => (int) json_decode((string) AppSetting::query()->whereKey(self::KEY)->value('value'), true));
    }

    public function update(bool $enabled): void
    {
        AppSetting::query()->updateOrCreate(['key' => self::KEY], ['value' => json_encode($enabled)]);
        Cache::forget(self::KEY);
    }
}
