<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Support;

final class RxRules
{
    public const array SECTION_KEYS = ['complaints', 'history', 'examinations', 'diagnoses', 'investigations', 'medicines', 'advices', 'followUp'];

    public const array PATIENT_FIELDS = ['name', 'age', 'gender', 'weight', 'code', 'phone', 'bloodGroup', 'date', 'number'];

    public const array PRESET_KEYS = ['complaints', 'examinations', 'diagnoses', 'investigations', 'advices', 'medicines', 'doses', 'durations', 'instructions'];

    public static function content(string $prefix = 'content'): array
    {
        $rules = [
            $prefix => ['required', 'array'],
            "{$prefix}.complaints" => ['present', 'array', 'max:30'],
            "{$prefix}.complaints.*.text" => ['required', 'string', 'max:200'],
            "{$prefix}.complaints.*.duration" => ['nullable', 'string', 'max:60'],
            "{$prefix}.complaints.*.note" => ['nullable', 'string', 'max:300'],
            "{$prefix}.history" => ['present', 'array'],
            "{$prefix}.vitals" => ['present', 'array'],
            "{$prefix}.examinations" => ['present', 'array', 'max:30'],
            "{$prefix}.examinations.*.text" => ['required', 'string', 'max:200'],
            "{$prefix}.examinations.*.value" => ['nullable', 'string', 'max:100'],
            "{$prefix}.diagnoses" => ['present', 'array', 'max:20'],
            "{$prefix}.diagnoses.*.text" => ['required', 'string', 'max:200'],
            "{$prefix}.diagnoses.*.certainty" => ['required', 'in:confirmed,suspected,provisional'],
            "{$prefix}.investigations" => ['present', 'array', 'max:40'],
            "{$prefix}.investigations.*.text" => ['required', 'string', 'max:200'],
            "{$prefix}.investigations.*.instruction" => ['nullable', 'string', 'max:200'],
            "{$prefix}.medicines" => ['present', 'array', 'max:40'],
            "{$prefix}.medicines.*.name" => ['required', 'string', 'max:150'],
            "{$prefix}.medicines.*.generic" => ['nullable', 'string', 'max:150'],
            "{$prefix}.medicines.*.note" => ['nullable', 'string', 'max:300'],
            "{$prefix}.medicines.*.custom" => ['nullable', 'boolean'],
            "{$prefix}.medicines.*.steps" => ['present', 'array', 'max:10'],
            "{$prefix}.medicines.*.steps.*.frequency" => ['nullable', 'string', 'max:60'],
            "{$prefix}.medicines.*.steps.*.instruction" => ['nullable', 'string', 'max:100'],
            "{$prefix}.medicines.*.steps.*.duration" => ['nullable', 'string', 'max:60'],
            "{$prefix}.advices" => ['present', 'array', 'max:40'],
            "{$prefix}.advices.*" => ['string', 'max:300'],
            "{$prefix}.followUp" => ['present', 'array'],
            "{$prefix}.followUp.mode" => ['required', 'in:none,after,date,as_needed'],
            "{$prefix}.followUp.unit" => ['nullable', 'in:day,week,month'],
            "{$prefix}.followUp.value" => ['nullable', 'string', 'max:10'],
            "{$prefix}.followUp.date" => ['nullable', 'date_format:Y-m-d'],
            "{$prefix}.followUp.note" => ['nullable', 'string', 'max:200'],
        ];

        foreach (['allergies', 'conditions', 'medications', 'surgeries', 'family'] as $key) {
            $rules["{$prefix}.history.{$key}"] = ['nullable', 'array', 'max:30'];
            $rules["{$prefix}.history.{$key}.*.text"] = ['required', 'string', 'max:200'];
            $rules["{$prefix}.history.{$key}.*.note"] = ['nullable', 'string', 'max:300'];
        }

        foreach (['bp', 'pulse', 'temperature', 'spo2', 'rr', 'weight', 'height', 'rbs'] as $key) {
            $rules["{$prefix}.vitals.{$key}"] = ['nullable', 'string', 'max:20'];
        }

        return $rules;
    }

    public static function layout(): array
    {
        return [
            'sections' => ['required', 'array', 'size:8'],
            'sections.*.key' => ['required', 'in:'.implode(',', self::SECTION_KEYS), 'distinct'],
            'sections.*.title' => ['required', 'string', 'max:60'],
            'sections.*.visible' => ['required', 'boolean'],
            'sections.*.column' => ['required', 'in:left,right'],
            'sections.*.style' => ['nullable', 'array'],
            'sections.*.style.size' => ['nullable', 'integer', 'between:6,24'],
            'sections.*.style.bold' => ['nullable', 'boolean'],
            'sections.*.style.italic' => ['nullable', 'boolean'],
            'sections.*.style.underline' => ['nullable', 'boolean'],
            'sections.*.style.color' => ['nullable', 'string', 'max:20'],
            'sections.*.style.gap' => ['nullable', 'integer', 'between:0,40'],
            'sections.*.style.bullet' => ['nullable', 'in:dot,number,none'],
            'leftWidth' => ['required', 'integer', 'between:15,60'],
            'divider' => ['required', 'boolean'],
            'signatureLine' => ['required', 'boolean'],
        ];
    }

    public static function print(): array
    {
        return [
            'paper' => ['required', 'in:A4,A5,Letter,Legal'],
            'orientation' => ['required', 'in:portrait,landscape'],
            'margins' => ['required', 'array'],
            'margins.*' => ['integer', 'between:0,60'],
            'fontSize' => ['required', 'integer', 'between:6,18'],
            'showHeader' => ['required', 'boolean'],
            'headerSpace' => ['required', 'integer', 'between:0,120'],
            'headerCells' => ['present', 'array', 'max:6'],
            'headerBanner' => ['nullable', 'string', 'max:500000'],
            'patientFields' => ['required', 'array', 'max:9'],
            'patientFields.*' => ['in:'.implode(',', self::PATIENT_FIELDS)],
            'patientLabels' => ['present', 'array'],
            'patientWidths' => ['present', 'array'],
            'showFooter' => ['required', 'boolean'],
            'footerCells' => ['present', 'array', 'max:6'],
            'footerBanner' => ['nullable', 'string', 'max:500000'],
            'footerText' => ['nullable', 'string', 'max:300'],
            'showSignature' => ['required', 'boolean'],
        ];
    }

    public static function presets(): array
    {
        $rules = [];

        foreach (self::PRESET_KEYS as $key) {
            $rules[$key] = ['present', 'array', 'max:200'];
            $rules["{$key}.*"] = ['string', 'max:150'];
        }

        return $rules;
    }
}
