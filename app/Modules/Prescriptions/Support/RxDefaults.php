<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Support;

final class RxDefaults
{
    public static function content(): array
    {
        return [
            'complaints' => [],
            'history' => ['conditions' => [], 'medications' => [], 'investigations' => [], 'family' => [], 'lifestyle' => [], 'surgeries' => [], 'allergies' => []],
            'vitals' => array_fill_keys(['bp', 'pulse', 'temperature', 'spo2', 'rr', 'weight', 'height', 'rbs'], ''),
            'examinations' => [],
            'diagnoses' => [],
            'investigations' => [],
            'medicines' => [],
            'advices' => [],
            'followUp' => ['mode' => 'none', 'value' => '', 'unit' => 'day', 'date' => '', 'note' => '', 'advices' => []],
            'custom' => [],
        ];
    }

    public static function normalize(array $content): array
    {
        $clean = self::fill($content);
        $defaults = self::content();

        return [
            ...$defaults,
            ...array_intersect_key($clean, $defaults),
            'history' => [...$defaults['history'], ...(is_array($clean['history'] ?? null) ? $clean['history'] : [])],
            'vitals' => [...$defaults['vitals'], ...(is_array($clean['vitals'] ?? null) ? $clean['vitals'] : [])],
            'followUp' => [...$defaults['followUp'], ...(is_array($clean['followUp'] ?? null) ? $clean['followUp'] : [])],
            'custom' => self::custom($clean['custom'] ?? null),
        ];
    }

    public static function expose(array $content): array
    {
        $custom = $content['custom'] ?? null;

        return [...$content, 'custom' => (object) (is_array($custom) ? $custom : [])];
    }

    public static function custom(mixed $custom): array
    {
        if (! is_array($custom)) {
            return [];
        }

        $sections = [];

        foreach ($custom as $key => $items) {
            if (! is_string($key) || ! is_array($items)) {
                continue;
            }

            $sections[$key] = [];

            foreach ($items as $item) {
                if (! is_array($item) || ! is_string($item['text'] ?? null) || $item['text'] === '') {
                    continue;
                }

                $sections[$key][] = [
                    'text' => $item['text'],
                    'duration' => is_string($item['duration'] ?? null) ? $item['duration'] : '',
                    'note' => is_string($item['note'] ?? null) ? $item['note'] : '',
                ];
            }
        }

        return $sections;
    }

    public static function settings(): array
    {
        return json_decode(file_get_contents(database_path('seeders/data/rx-settings.json')), true, flags: JSON_THROW_ON_ERROR);
    }

    private static function fill(mixed $value): mixed
    {
        if (is_array($value)) {
            return array_map(self::fill(...), $value);
        }

        return $value ?? '';
    }
}
