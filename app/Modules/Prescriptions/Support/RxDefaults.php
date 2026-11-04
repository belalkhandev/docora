<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Support;

final class RxDefaults
{
    public static function content(): array
    {
        return [
            'complaints' => [],
            'history' => ['allergies' => [], 'conditions' => [], 'medications' => [], 'surgeries' => [], 'family' => []],
            'vitals' => array_fill_keys(['bp', 'pulse', 'temperature', 'spo2', 'rr', 'weight', 'height', 'rbs'], ''),
            'examinations' => [],
            'diagnoses' => [],
            'investigations' => [],
            'medicines' => [],
            'advices' => [],
            'followUp' => ['mode' => 'none', 'value' => '', 'unit' => 'day', 'date' => '', 'note' => ''],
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
        ];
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
