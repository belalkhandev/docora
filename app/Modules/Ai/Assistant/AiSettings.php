<?php

declare(strict_types=1);

namespace App\Modules\Ai\Assistant;

use App\Modules\Ai\Models\AppSetting;
use Illuminate\Support\Facades\Cache;

/**
 * Admin-controlled switches for the AI assistant, stored in the database.
 */
final class AiSettings
{
    private const string CACHE_KEY = 'ai.settings';

    /** Gemini prebuilt voices with their style, for the admin picker. */
    public const array VOICES = [
        'Kore' => 'Firm', 'Puck' => 'Upbeat', 'Charon' => 'Informative', 'Zephyr' => 'Bright', 'Fenrir' => 'Excitable',
        'Leda' => 'Youthful', 'Orus' => 'Firm', 'Aoede' => 'Breezy', 'Callirrhoe' => 'Easy-going', 'Autonoe' => 'Bright',
        'Enceladus' => 'Breathy', 'Iapetus' => 'Clear', 'Umbriel' => 'Easy-going', 'Algieba' => 'Smooth', 'Despina' => 'Smooth',
        'Erinome' => 'Clear', 'Algenib' => 'Gravelly', 'Rasalgethi' => 'Informative', 'Laomedeia' => 'Upbeat', 'Achernar' => 'Soft',
        'Alnilam' => 'Firm', 'Schedar' => 'Even', 'Gacrux' => 'Mature', 'Pulcherrima' => 'Forward', 'Achird' => 'Friendly',
        'Zubenelgenubi' => 'Casual', 'Vindemiatrix' => 'Gentle', 'Sadachbia' => 'Lively', 'Sadaltager' => 'Knowledgeable', 'Sulafat' => 'Warm',
    ];

    /** @return array<string, mixed> */
    public function defaults(): array
    {
        return [
            'enabled' => true,
            'text_enabled' => true,
            'voice_enabled' => false,
            'voice' => 'Kore',
            'assistant_name' => 'Docora Assistant',
            'text_model' => (string) config('docora.ai.gemini.text_model'),
            'live_model' => (string) config('docora.ai.gemini.live_model'),
            'max_results' => 4,
            'greeting_en' => 'Hi! Tell me what you need: a symptom, a specialty or a doctor\'s name. I can find doctors near you and help you book.',
            'greeting_bn' => 'আসসালামু আলাইকুম! আপনার সমস্যা, কোন স্পেশালিষ্ট বা ডাক্তারের নাম বলুন। আমি কাছের ডাক্তার খুঁজে দেব এবং অ্যাপয়েন্টমেন্ট নিতে সাহায্য করব।',
        ];
    }

    /** @return array<string, mixed> */
    public function all(): array
    {
        $stored = Cache::rememberForever(self::CACHE_KEY, fn (): array => AppSetting::query()
            ->where('key', 'like', 'ai.%')
            ->pluck('value', 'key')
            ->mapWithKeys(fn ($value, $key): array => [substr((string) $key, 3) => json_decode((string) $value, true)])
            ->all());

        return array_replace($this->defaults(), array_filter($stored, fn ($value): bool => $value !== null));
    }

    public function get(string $key): mixed
    {
        return $this->all()[$key] ?? null;
    }

    /** @param array<string, mixed> $values */
    public function update(array $values): void
    {
        foreach (array_intersect_key($values, $this->defaults()) as $key => $value) {
            AppSetting::query()->updateOrCreate(['key' => 'ai.'.$key], ['value' => json_encode($value, JSON_UNESCAPED_UNICODE)]);
        }

        Cache::forget(self::CACHE_KEY);
    }

    public function configured(): bool
    {
        return (string) config('docora.ai.gemini.key') !== '';
    }

    public function enabled(): bool
    {
        return (bool) $this->get('enabled') && ($this->textEnabled() || $this->voiceEnabled());
    }

    public function textEnabled(): bool
    {
        return (bool) $this->get('enabled') && (bool) $this->get('text_enabled');
    }

    public function voiceEnabled(): bool
    {
        return (bool) $this->get('enabled') && (bool) $this->get('voice_enabled');
    }

    /** @return array<string, mixed> */
    public function publicConfig(string $locale): array
    {
        $all = $this->all();

        return [
            'enabled' => $this->enabled(),
            'text' => $this->textEnabled(),
            'voice' => $this->voiceEnabled(),
            'configured' => $this->configured(),
            'name' => $all['assistant_name'],
            'voice_name' => $all['voice'],
            'greeting' => $locale === 'bn' ? $all['greeting_bn'] : $all['greeting_en'],
        ];
    }
}
