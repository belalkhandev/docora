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
            'vitals' => [...array_fill_keys(['bp', 'pulse', 'temperature', 'spo2', 'rr', 'weight', 'height', 'rbs'], ''), 'temperature_unit' => 'f', 'weight_unit' => 'kg', 'height_unit' => 'cm'],
            'bodyMetrics' => array_fill_keys(['activity_level', 'extra_calories', 'bmi', 'bmi_category', 'bsa', 'bmr', 'tdee', 'ideal_weight', 'ideal_bmi', 'target_calories'], '') + ['ideal_weight_unit' => 'kg'],
            'gynaeHistory' => array_fill_keys(['cycle_type', 'cycle_note', 'menstrual_days', 'cycle_days', 'menarche_age', 'menopause_age', 'lmp', 'lmp_note', 'edd', 'edd_note', 'marital_status', 'married_years', 'married_months', 'gravida', 'para_term', 'para_preterm', 'abortions', 'living_children', 'last_child_age', 'obstetric_note', 'contraception_method', 'contraception_note'], ''),
            'gynaeExam' => array_fill_keys(['sfh', 'fetal_movement', 'fhs_status', 'fhs_rate', 'presentation', 'os', 'cervix', 'effacement', 'station', 'membrane', 'abdomen_status', 'abdomen_uterus_size', 'abdomen_uterus_unit', 'abdomen_uterus_note', 'abdomen_lump', 'pv_inspection', 'speculum_cervix', 'bimanual_uterus_size', 'bimanual_uterus_unit', 'bimanual_uterus_note', 'fornices', 'cmt', 'bleeding', 'wound_status', 'wound_note', 'other_findings'], ''),
            'breastExam' => ['left' => self::breastSide(), 'right' => self::breastSide()],
            'observations' => [],
            'referrals' => [],
            'specialNote' => '',
            'examinations' => [],
            'diagnoses' => [],
            'investigations' => [],
            'medicines' => [],
            'advices' => [],
            'followUp' => ['mode' => 'none', 'value' => '', 'unit' => 'day', 'date' => '', 'note' => '', 'advices' => []],
            'custom' => [],
        ];
    }

    public static function breastSide(): array
    {
        return [
            ...array_fill_keys(['lump', 'lump_uoq', 'lump_loq', 'lump_uiq', 'lump_liq', 'nipple_retraction', 'nipple_erosion', 'nipple_crack', 'nipple_discoloration', 'node_pectoral', 'node_medial', 'node_lateral', 'node_apical'], false),
            ...array_fill_keys(['lump_size', 'lump_size_unit', 'margin', 'temperature', 'skin', 'consistency', 'mobility', 'nipple_other', 'node_count', 'node_size', 'node_size_unit', 'lymph_other', 'note'], ''),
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
            'bodyMetrics' => [...$defaults['bodyMetrics'], ...(is_array($clean['bodyMetrics'] ?? null) ? $clean['bodyMetrics'] : [])],
            'gynaeHistory' => [...$defaults['gynaeHistory'], ...(is_array($clean['gynaeHistory'] ?? null) ? $clean['gynaeHistory'] : [])],
            'gynaeExam' => [...$defaults['gynaeExam'], ...(is_array($clean['gynaeExam'] ?? null) ? $clean['gynaeExam'] : [])],
            'breastExam' => [
                'left' => [...$defaults['breastExam']['left'], ...(is_array($clean['breastExam']['left'] ?? null) ? $clean['breastExam']['left'] : [])],
                'right' => [...$defaults['breastExam']['right'], ...(is_array($clean['breastExam']['right'] ?? null) ? $clean['breastExam']['right'] : [])],
            ],
            'followUp' => [...$defaults['followUp'], ...(is_array($clean['followUp'] ?? null) ? $clean['followUp'] : [])],
            'custom' => self::custom($clean['custom'] ?? null),
        ];
    }

    /**
     * Weight, height and body metrics come from the patient record, so they alone do not count as something written.
     */
    public static function isBlank(array $content): bool
    {
        $lists = ['complaints', 'history', 'observations', 'examinations', 'diagnoses', 'investigations', 'medicines', 'advices', 'referrals', 'specialNote', 'custom', 'gynaeHistory', 'gynaeExam', 'breastExam'];
        $written = array_intersect_key($content, array_flip($lists));
        $written['vitals'] = array_diff_key($content['vitals'] ?? [], array_flip(['weight', 'height']));
        $written['followUp'] = [
            'mode' => ($content['followUp']['mode'] ?? 'none') === 'none' ? '' : $content['followUp']['mode'],
            'advices' => $content['followUp']['advices'] ?? [],
        ];

        return ! self::hasValue($written);
    }

    private static function hasValue(array $values): bool
    {
        foreach ($values as $key => $value) {
            if (is_string($key) && str_ends_with($key, '_unit')) {
                continue;
            }

            if (is_array($value) ? self::hasValue($value) : filled($value) && $value !== false) {
                return true;
            }
        }

        return false;
    }

    public static function expose(array $content): array
    {
        $content = self::fill($content);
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
