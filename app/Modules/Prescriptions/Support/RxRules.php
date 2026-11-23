<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Support;

use Closure;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Validator as ValidatorInstance;

final class RxRules
{
    public const string CUSTOM_KEY_PATTERN = '/^custom_[a-z0-9]{4,16}$/';

    public const int MAX_CUSTOM_SECTIONS = 30;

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
            "{$prefix}.medicines.*.form" => ['nullable', 'string', 'max:30'],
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
            "{$prefix}.followUp.advices" => ['nullable', 'array', 'max:10'],
            "{$prefix}.followUp.advices.*" => ['string', 'max:300'],
            "{$prefix}.custom" => ['nullable', 'array', self::customKeys(...)],
            "{$prefix}.custom.*" => ['array', 'max:50'],
            "{$prefix}.custom.*.*" => ['array'],
            "{$prefix}.custom.*.*.text" => ['required', 'string', 'max:2000'],
            "{$prefix}.custom.*.*.duration" => ['nullable', 'string', 'max:60'],
            "{$prefix}.custom.*.*.note" => ['nullable', 'string', 'max:200'],
        ];

        foreach (['conditions', 'medications', 'investigations', 'family', 'lifestyle', 'surgeries', 'allergies'] as $key) {
            $rules["{$prefix}.history.{$key}"] = ['nullable', 'array', 'max:30'];
            $rules["{$prefix}.history.{$key}.*.text"] = ['required', 'string', 'max:200'];
            $rules["{$prefix}.history.{$key}.*.note"] = ['nullable', 'string', 'max:300'];
        }

        foreach (['bp', 'pulse', 'temperature', 'spo2', 'rr', 'weight', 'height', 'rbs'] as $key) {
            $rules["{$prefix}.vitals.{$key}"] = ['nullable', 'string', 'max:20'];
        }

        return $rules;
    }

    public static function validateLayout(array $input): array
    {
        return Validator::make($input, self::layout())->after(self::checkLayout(...))->validate();
    }

    public static function layout(): array
    {
        return [
            'sections' => ['required', 'array', 'min:'.count(self::SECTION_KEYS), 'max:'.(count(self::SECTION_KEYS) + self::MAX_CUSTOM_SECTIONS)],
            'sections.*.key' => ['required', 'string', 'regex:/^('.implode('|', self::SECTION_KEYS).'|custom_[a-z0-9]{4,16})$/', 'distinct'],
            'sections.*.title' => ['required', 'string', 'max:60'],
            'sections.*.visible' => ['required', 'boolean'],
            'sections.*.column' => ['required', 'in:left,right'],
            'sections.*.print' => ['nullable', 'boolean'],
            'sections.*.custom' => ['nullable', 'array'],
            'sections.*.custom.search' => ['nullable', 'boolean'],
            'sections.*.custom.duration' => ['nullable', 'boolean'],
            'sections.*.custom.note' => ['nullable', 'boolean'],
            'sections.*.custom.textarea' => ['nullable', 'boolean'],
            'sections.*.medicine' => ['nullable', 'array'],
            'sections.*.medicine.bullet' => ['nullable', 'in:dot,number,none'],
            'sections.*.medicine.showGeneric' => ['nullable', 'boolean'],
            'sections.*.medicine.showForm' => ['nullable', 'boolean'],
            'sections.*.medicine.generic' => ['nullable', 'array'],
            'sections.*.medicine.generic.size' => ['nullable', 'numeric', 'between:6,24'],
            'sections.*.medicine.generic.bold' => ['nullable', 'boolean'],
            'sections.*.medicine.generic.italic' => ['nullable', 'boolean'],
            'sections.*.medicine.generic.underline' => ['nullable', 'boolean'],
            'sections.*.medicine.generic.color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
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
            'paper' => ['required', 'in:A4,A5,Letter,Half Letter,Legal,B5,A6,Executive'],
            'orientation' => ['required', 'in:portrait,landscape'],
            'margins' => ['required', 'array'],
            'margins.*' => ['numeric', 'between:0,60'],
            'fontSize' => ['required', 'integer', 'between:6,18'],
            'showHeader' => ['required', 'boolean'],
            'headerSpace' => ['required', 'numeric', 'between:0,120'],
            'footerSpace' => ['nullable', 'numeric', 'between:0,120'],
            'headerCells' => ['present', 'array', 'max:6'],
            'headerBanner' => ['nullable', 'string', 'max:500000'],
            'patientFields' => ['required', 'array', 'max:9'],
            'patientFields.*' => ['in:'.implode(',', self::PATIENT_FIELDS)],
            'patientLabels' => ['present', 'array'],
            'patientWidths' => ['present', 'array'],
            'patientWidths.*' => ['numeric', 'between:5,100'],
            'patientSizes' => ['nullable', 'array'],
            'patientSizes.*' => ['numeric', 'between:0.3,8'],
            'patientGap' => ['nullable', 'numeric', 'between:0,2'],
            'patientSpaceTop' => ['nullable', 'numeric', 'between:0,2'],
            'patientSpaceBottom' => ['nullable', 'numeric', 'between:0,2'],
            'patientSpacing' => ['nullable', 'array'],
            'patientSpacing.*.margin' => ['array'],
            'patientSpacing.*.margin.*' => ['numeric', 'between:0,1.5'],
            'patientSpacing.*.padding' => ['array'],
            'patientSpacing.*.padding.*' => ['numeric', 'between:0,1.5'],
            'patientSamples' => ['nullable', 'array'],
            'patientSamples.*' => ['nullable', 'string', 'max:60'],
            'genderFormat' => ['nullable', 'in:full,short'],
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

    public static function customKeys(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_array($value)) {
            return;
        }

        foreach (array_keys($value) as $key) {
            if (! is_string($key) || preg_match(self::CUSTOM_KEY_PATTERN, $key) !== 1) {
                $fail(__('prescriptions::messages.custom_key'));

                return;
            }
        }
    }

    private static function checkLayout(ValidatorInstance $validator): void
    {
        $sections = $validator->getData()['sections'] ?? null;

        if (! is_array($sections)) {
            return;
        }

        $errors = $validator->errors();
        $builtIns = array_fill_keys(self::SECTION_KEYS, 0);
        $titles = [];

        foreach ($sections as $index => $section) {
            if (! is_array($section)) {
                continue;
            }

            $key = $section['key'] ?? null;
            $custom = is_string($key) && preg_match(self::CUSTOM_KEY_PATTERN, $key) === 1;

            if (is_string($key) && isset($builtIns[$key])) {
                $builtIns[$key]++;

                if (($section['custom'] ?? null) !== null) {
                    $errors->add("sections.{$index}.custom", __('prescriptions::messages.custom_forbidden'));
                }

                if ($key !== 'medicines' && ($section['medicine'] ?? null) !== null) {
                    $errors->add("sections.{$index}.medicine", __('prescriptions::messages.medicine_forbidden'));
                }
            }

            if ($custom) {
                $config = $section['custom'] ?? null;

                if (! is_array($config)) {
                    $errors->add("sections.{$index}.custom", __('prescriptions::messages.custom_required'));
                } else {
                    foreach (['search', 'duration', 'note'] as $flag) {
                        if (($config[$flag] ?? null) === null) {
                            $errors->add("sections.{$index}.custom.{$flag}", __('prescriptions::messages.custom_required'));
                        }
                    }
                }
            }

            $title = $section['title'] ?? null;

            if (is_string($title)) {
                $titles[$index] = ['custom' => $custom, 'title' => trim($title), 'name' => mb_strtolower(trim($title))];
            }
        }

        if (in_array(0, $builtIns, true) || max($builtIns) > 1) {
            $errors->add('sections', __('prescriptions::messages.layout_incomplete'));
        }

        $builtInNames = array_column(array_filter($titles, fn (array $entry): bool => ! $entry['custom']), 'name');
        $seen = [];

        foreach ($titles as $index => $entry) {
            if ($entry['custom'] && (isset($seen[$entry['name']]) || in_array($entry['name'], $builtInNames, true))) {
                $errors->add("sections.{$index}.title", "A section named “{$entry['title']}” already exists.");
            }

            $seen[$entry['name']] = true;
        }
    }
}
