<?php

declare(strict_types=1);

namespace App\Modules\Sms\Services;

use App\Modules\Ai\Models\AppSetting;
use App\Modules\Sms\Enums\SmsType;
use Illuminate\Support\Facades\Cache;

final class SmsRates
{
    private const string CACHE_KEY = 'sms.settings';

    public function defaults(): array
    {
        return [
            'rate_non_masking' => 0.5,
            'rate_masking' => 1.0,
            'min_purchase' => 100,
            'payment_note' => '',
        ];
    }

    public function all(): array
    {
        $stored = Cache::rememberForever(self::CACHE_KEY, fn (): array => AppSetting::query()
            ->where('key', 'like', 'sms.%')
            ->pluck('value', 'key')
            ->mapWithKeys(fn ($value, $key): array => [substr((string) $key, 4) => json_decode((string) $value, true)])
            ->all());

        return array_replace($this->defaults(), array_filter($stored, fn ($value): bool => $value !== null));
    }

    public function update(array $values): void
    {
        foreach (array_intersect_key($values, $this->defaults()) as $key => $value) {
            AppSetting::query()->updateOrCreate(['key' => 'sms.'.$key], ['value' => json_encode($value, JSON_UNESCAPED_UNICODE)]);
        }

        Cache::forget(self::CACHE_KEY);
    }

    public function rate(SmsType $type): float
    {
        return (float) $this->all()[$type === SmsType::Masking ? 'rate_masking' : 'rate_non_masking'];
    }

    public function cost(SmsType $type, int $segments): float
    {
        return round($this->rate($type) * $segments, 2);
    }

    public function minPurchase(): int
    {
        return (int) $this->all()['min_purchase'];
    }

    public function paymentNote(): string
    {
        return (string) $this->all()['payment_note'];
    }
}
