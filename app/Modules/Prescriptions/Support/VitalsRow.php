<?php

namespace App\Modules\Prescriptions\Support;

use Illuminate\Database\Eloquent\Model;

final class VitalsRow
{
    /**
     * The database columns for what was typed, or null when nothing readable was typed.
     *
     * @param  array<string, mixed>  $vitals
     * @return array<string, mixed>|null
     */
    public static function columns(array $vitals): ?array
    {
        $vitals = [...RxDefaults::content()['vitals'], ...$vitals];
        [$systolic, $diastolic] = self::pressure((string) $vitals['bp']);

        $row = [
            'bp_systolic' => $systolic,
            'bp_diastolic' => $diastolic,
            'heart_rate' => self::number($vitals['pulse']),
            'temperature' => self::number($vitals['temperature']),
            'spo2' => self::number($vitals['spo2']),
            'respiratory_rate' => self::number($vitals['rr']),
            'weight' => self::number($vitals['weight']),
            'height' => self::number($vitals['height']),
            'rbs' => self::number($vitals['rbs']),
        ];

        if (array_filter($row, fn (mixed $value): bool => $value !== null) === []) {
            return null;
        }

        return [
            ...$row,
            'temperature_unit' => self::unit($vitals['temperature_unit'], ['c', 'f'], 'f'),
            'weight_unit' => self::unit($vitals['weight_unit'], ['kg', 'lb'], 'kg'),
            'height_unit' => self::unit($vitals['height_unit'], ['cm', 'in'], 'cm'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function typed(Model $row): array
    {
        $systolic = $row->getAttribute('bp_systolic');
        $diastolic = $row->getAttribute('bp_diastolic');

        return [
            'bp' => $systolic === null ? '' : $systolic.($diastolic === null ? '' : "/{$diastolic}"),
            'pulse' => (string) $row->getAttribute('heart_rate'),
            'temperature' => self::text($row->getAttribute('temperature')),
            'temperature_unit' => $row->getAttribute('temperature_unit'),
            'spo2' => (string) $row->getAttribute('spo2'),
            'rr' => (string) $row->getAttribute('respiratory_rate'),
            'weight' => self::text($row->getAttribute('weight')),
            'weight_unit' => $row->getAttribute('weight_unit'),
            'height' => self::text($row->getAttribute('height')),
            'height_unit' => $row->getAttribute('height_unit'),
            'rbs' => self::text($row->getAttribute('rbs')),
        ];
    }

    private static function pressure(string $value): array
    {
        if (preg_match('/^\s*(\d{2,3})\s*(?:\/\s*(\d{2,3}))?\s*$/', $value, $match) !== 1) {
            return [null, null];
        }

        return [(int) $match[1], isset($match[2]) ? (int) $match[2] : null];
    }

    private static function number(mixed $value): int|float|null
    {
        $value = trim((string) $value);

        return is_numeric($value) && (float) $value >= 0 ? $value + 0 : null;
    }

    private static function unit(mixed $value, array $allowed, string $default): string
    {
        return in_array($value, $allowed, true) ? $value : $default;
    }

    private static function text(mixed $value): string
    {
        return $value === null ? '' : rtrim(rtrim((string) $value, '0'), '.');
    }
}
