<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Sections;

use App\Modules\Prescriptions\Models\Prescription;
use App\Modules\Prescriptions\Models\PrescriptionVital;
use App\Modules\Prescriptions\Support\RxDefaults;

final class VitalsSection implements PrescriptionSection
{
    public function relations(): array
    {
        return ['vitals'];
    }

    public function write(Prescription $prescription, array $content): void
    {
        PrescriptionVital::query()->where('prescription_id', $prescription->id)->delete();

        $vitals = [...RxDefaults::content()['vitals'], ...($content['vitals'] ?? [])];
        [$systolic, $diastolic] = $this->pressure((string) $vitals['bp']);

        $row = [
            'bp_systolic' => $systolic,
            'bp_diastolic' => $diastolic,
            'heart_rate' => $this->number($vitals['pulse']),
            'temperature' => $this->number($vitals['temperature']),
            'spo2' => $this->number($vitals['spo2']),
            'respiratory_rate' => $this->number($vitals['rr']),
            'weight' => $this->number($vitals['weight']),
            'height' => $this->number($vitals['height']),
            'rbs' => $this->number($vitals['rbs']),
        ];

        if (array_filter($row, fn (mixed $value): bool => $value !== null) === []) {
            return;
        }

        PrescriptionVital::query()->insert([
            'prescription_id' => $prescription->id,
            ...$row,
            'temperature_unit' => $this->unit($vitals['temperature_unit'], ['c', 'f'], 'f'),
            'weight_unit' => $this->unit($vitals['weight_unit'], ['kg', 'lb'], 'kg'),
            'height_unit' => $this->unit($vitals['height_unit'], ['cm', 'in'], 'cm'),
        ]);
    }

    public function read(Prescription $prescription): array
    {
        $row = $prescription->vitals;

        if ($row === null) {
            return [];
        }

        return ['vitals' => [
            'bp' => $row->bp_systolic === null ? '' : $row->bp_systolic.($row->bp_diastolic === null ? '' : "/{$row->bp_diastolic}"),
            'pulse' => (string) $row->heart_rate,
            'temperature' => $this->text($row->temperature),
            'temperature_unit' => $row->temperature_unit,
            'spo2' => (string) $row->spo2,
            'rr' => (string) $row->respiratory_rate,
            'weight' => $this->text($row->weight),
            'weight_unit' => $row->weight_unit,
            'height' => $this->text($row->height),
            'height_unit' => $row->height_unit,
            'rbs' => $this->text($row->rbs),
        ]];
    }

    private function pressure(string $value): array
    {
        if (preg_match('/^\s*(\d{2,3})\s*(?:\/\s*(\d{2,3}))?\s*$/', $value, $match) !== 1) {
            return [null, null];
        }

        return [(int) $match[1], isset($match[2]) ? (int) $match[2] : null];
    }

    private function number(mixed $value): int|float|null
    {
        $value = trim((string) $value);

        return is_numeric($value) && (float) $value >= 0 ? $value + 0 : null;
    }

    private function unit(mixed $value, array $allowed, string $default): string
    {
        return in_array($value, $allowed, true) ? $value : $default;
    }

    private function text(mixed $value): string
    {
        return $value === null ? '' : rtrim(rtrim((string) $value, '0'), '.');
    }
}
