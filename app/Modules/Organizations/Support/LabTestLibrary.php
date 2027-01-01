<?php

namespace App\Modules\Organizations\Support;

use App\Modules\Organizations\Enums\LabDepartment;
use App\Modules\Organizations\Enums\LabReportKind;
use App\Modules\Organizations\Enums\LabResultKind;

final class LabTestLibrary
{
    private const array REACTION = ['Non-reactive', 'Reactive'];

    private const array NEGATIVE = ['Negative', 'Positive'];

    private const array NIL = ['Nil', 'Trace', '+', '++', '+++'];

    private const array CELLS = ['Nil', '0-2', '2-4', '5-10', '10-20', 'Plenty'];

    /** @return array<string, array<string, mixed>> */
    public static function all(): array
    {
        $blood = LabDepartment::Haematology;
        $chemistry = LabDepartment::Biochemistry;
        $immunology = LabDepartment::Immunology;
        $hormone = LabDepartment::Hormone;
        $clinical = LabDepartment::ClinicalPathology;
        $serum = 'Serum';
        $whole = 'Whole blood (EDTA)';

        return [
            'cbc' => self::values('CBC (Complete Blood Count)', $blood, $whole, self::cbc()),
            'cbc_esr' => self::values('CBC with ESR', $blood, $whole, [...self::cbc(), self::esr()]),
            'pbf' => self::text('PBF (Peripheral Blood Film)', $blood, $whole, "RBC: Normocytic normochromic.\nWBC: Mature and within normal limits. No abnormal cells seen.\nPlatelets: Adequate."),
            'blood_group' => self::values('Blood Grouping & Rh Typing', $blood, $whole, [
                self::choice('ABO group', ['A', 'B', 'AB', 'O']),
                self::choice('Rh (D) factor', ['Positive', 'Negative']),
            ]),
            'pt' => self::values('Prothrombin Time (PT) with INR', $blood, 'Citrated plasma', [
                self::number('Prothrombin time, patient', 'seconds', 11, 14),
                self::number('Prothrombin time, control', 'seconds'),
                self::number('INR', null, 0.8, 1.2),
            ]),
            'rbs' => self::single('Random Blood Sugar (RBS)', $chemistry, 'Plasma', 'mmol/L', null, 7.8),
            'fbs' => self::single('Fasting Blood Sugar (FBS)', $chemistry, 'Plasma', 'mmol/L', 3.9, 6.1),
            'sugar_2h' => self::single('Blood Sugar 2 Hours After Breakfast', $chemistry, 'Plasma', 'mmol/L', null, 7.8),
            'ogtt' => self::values('OGTT (Oral Glucose Tolerance Test)', $chemistry, 'Plasma', [
                self::number('Fasting', 'mmol/L', 3.9, 6.1),
                self::number('2 hours after 75 g glucose', 'mmol/L', null, 7.8),
            ]),
            'hba1c' => self::values('HbA1c', $chemistry, $whole, [
                [...self::number('HbA1c', '%', null, 5.7), 'reference' => 'Below 5.7 normal, 5.7 - 6.4 prediabetes, 6.5 or more diabetes'],
            ]),
            'creatinine' => self::single('Serum Creatinine', $chemistry, $serum, 'mg/dL', 0.7, 1.3, 0.6, 1.1),
            'urea' => self::single('Blood Urea', $chemistry, $serum, 'mg/dL', 15, 40),
            'uric_acid' => self::single('Serum Uric Acid', $chemistry, $serum, 'mg/dL', 3.5, 7.2, 2.6, 6.0),
            'electrolytes' => self::values('Serum Electrolytes', $chemistry, $serum, [
                self::number('Sodium', 'mmol/L', 136, 145),
                self::number('Potassium', 'mmol/L', 3.5, 5.1),
                self::number('Chloride', 'mmol/L', 98, 107),
                self::number('Bicarbonate', 'mmol/L', 22, 29),
            ]),
            'lipid' => self::values('Lipid Profile', $chemistry, $serum, [
                self::number('Total cholesterol', 'mg/dL', null, 200),
                self::number('HDL cholesterol', 'mg/dL', 40, null, 50, null),
                self::number('LDL cholesterol', 'mg/dL', null, 100),
                self::number('Triglycerides', 'mg/dL', null, 150),
                self::number('VLDL cholesterol', 'mg/dL', null, 30),
                self::number('Non-HDL cholesterol', 'mg/dL', null, 130),
            ]),
            'lft' => self::values('Liver Function Test (LFT)', $chemistry, $serum, [
                self::number('Bilirubin, total', 'mg/dL', 0.2, 1.2),
                self::number('Bilirubin, direct', 'mg/dL', 0, 0.3),
                self::number('Bilirubin, indirect', 'mg/dL', 0.2, 0.9),
                self::number('SGPT (ALT)', 'U/L', 7, 56),
                self::number('SGOT (AST)', 'U/L', 10, 40),
                self::number('Alkaline phosphatase', 'U/L', 44, 147),
                self::number('Total protein', 'g/dL', 6.0, 8.3),
                self::number('Albumin', 'g/dL', 3.5, 5.0),
                self::number('Globulin', 'g/dL', 2.3, 3.5),
                self::number('A/G ratio', null, 1.2, 2.2),
            ]),
            'bilirubin' => self::single('Serum Bilirubin', $chemistry, $serum, 'mg/dL', 0.2, 1.2),
            'sgpt' => self::single('SGPT (ALT)', $chemistry, $serum, 'U/L', 7, 56),
            'sgot' => self::single('SGOT (AST)', $chemistry, $serum, 'U/L', 10, 40),
            'calcium' => self::single('Serum Calcium', $chemistry, $serum, 'mg/dL', 8.5, 10.5),
            'albumin' => self::single('Serum Albumin', $chemistry, $serum, 'g/dL', 3.5, 5.0),
            'crp' => self::single('CRP (C-Reactive Protein)', $immunology, $serum, 'mg/L', null, 6),
            'aso' => self::single('ASO Titre', $immunology, $serum, 'IU/mL', null, 200),
            'ra' => self::single('RA Factor', $immunology, $serum, 'IU/mL', null, 14),
            'hbsag' => self::reaction('HBsAg', $immunology, self::REACTION),
            'hcv' => self::reaction('Anti-HCV', $immunology, self::REACTION),
            'hiv' => self::reaction('Anti-HIV', $immunology, self::REACTION),
            'vdrl' => self::reaction('VDRL', $immunology, self::REACTION),
            'tpha' => self::reaction('TPHA', $immunology, self::REACTION),
            'dengue_ns1' => self::reaction('Dengue NS1 Antigen', $immunology, self::NEGATIVE),
            'dengue_ab' => self::values('Dengue IgG & IgM', $immunology, $serum, [
                self::choice('Dengue IgG', self::NEGATIVE, 'Negative'),
                self::choice('Dengue IgM', self::NEGATIVE, 'Negative'),
            ]),
            'malaria' => self::reaction('ICT for Malaria', $immunology, self::NEGATIVE, $whole),
            'widal' => self::values('Widal Test', $immunology, $serum, array_map(
                fn (string $name): array => [...self::choice($name, ['Below 1:80', '1:80', '1:160', '1:320', '1:640']), 'reference' => 'Below 1:80'],
                ['Salmonella Typhi O (TO)', 'Salmonella Typhi H (TH)', 'Salmonella Paratyphi A, H (AH)', 'Salmonella Paratyphi B, H (BH)'],
            )),
            'tsh' => self::single('TSH', $hormone, $serum, 'µIU/mL', 0.4, 4.0),
            'ft4' => self::single('Free T4 (FT4)', $hormone, $serum, 'ng/dL', 0.8, 1.8),
            'thyroid' => self::values('T3, T4, TSH', $hormone, $serum, [
                self::number('T3', 'ng/mL', 0.6, 2.0),
                self::number('T4', 'µg/dL', 5.0, 12.0),
                self::number('TSH', 'µIU/mL', 0.4, 4.0),
            ]),
            'urine' => self::values('Urine R/M/E', $clinical, 'Urine', self::urine()),
            'pregnancy' => self::values('Urine for Pregnancy Test', $clinical, 'Urine', [self::choice('Pregnancy test (hCG)', self::NEGATIVE)]),
            'stool' => self::values('Stool R/M/E', $clinical, 'Stool', self::stool()),
            'chest' => self::text('X-ray Chest P/A View', LabDepartment::Imaging, null, "Trachea: Central.\nDiaphragm: Normal in position and contour.\nHeart: Normal in transverse diameter.\nLung fields: Clear.\nBony thorax: No abnormality seen."),
            'ecg' => self::text('ECG', LabDepartment::Cardiology, null, "Rate:\nRhythm:\nAxis:\nP wave:\nPR interval:\nQRS complex:\nST segment:\nT wave:"),
        ];
    }

    /** @return list<array<string, mixed>> */
    private static function cbc(): array
    {
        $count = 'Total count';
        $differential = 'Differential count';
        $index = 'Red cell indices';

        return [
            [...self::number('Haemoglobin', 'g/dL', 13.0, 17.0, 12.0, 15.5), 'section' => $count],
            [...self::number('RBC count', '10⁶/µL', 4.5, 5.9, 4.1, 5.1), 'section' => $count],
            [...self::number('WBC count', '10³/µL', 4.0, 11.0), 'section' => $count],
            [...self::number('Platelet count', '10³/µL', 150, 400), 'section' => $count],
            [...self::number('Neutrophils', '%', 40, 75), 'section' => $differential],
            [...self::number('Lymphocytes', '%', 20, 45), 'section' => $differential],
            [...self::number('Monocytes', '%', 2, 10), 'section' => $differential],
            [...self::number('Eosinophils', '%', 1, 6), 'section' => $differential],
            [...self::number('Basophils', '%', 0, 1), 'section' => $differential],
            [...self::number('Haematocrit (HCT)', '%', 40, 52, 36, 48), 'section' => $index],
            [...self::number('MCV', 'fL', 80, 100), 'section' => $index],
            [...self::number('MCH', 'pg', 27, 33), 'section' => $index],
            [...self::number('MCHC', 'g/dL', 32, 36), 'section' => $index],
        ];
    }

    /** @return array<string, mixed> */
    private static function esr(): array
    {
        return [...self::number('ESR (Westergren)', 'mm in 1st hour', 0, 15, 0, 20), 'section' => 'ESR'];
    }

    /** @return list<array<string, mixed>> */
    private static function urine(): array
    {
        return [
            ...self::section('Physical examination', [
                self::choice('Colour', ['Straw', 'Pale yellow', 'Yellow', 'Dark yellow', 'Reddish']),
                self::choice('Appearance', ['Clear', 'Hazy', 'Turbid']),
                self::choice('Sediment', self::NIL, 'Nil'),
            ]),
            ...self::section('Chemical examination', [
                self::choice('Reaction', ['Acidic', 'Neutral', 'Alkaline']),
                self::choice('Albumin', self::NIL, 'Nil'),
                self::choice('Sugar', self::NIL, 'Nil'),
            ]),
            ...self::section('Microscopic examination (per HPF)', [
                [...self::choice('Pus cells', self::CELLS), 'reference' => '0 - 5'],
                self::choice('Epithelial cells', self::CELLS),
                self::choice('RBC', self::CELLS, 'Nil'),
                self::choice('Casts', ['Nil', 'Hyaline', 'Granular', 'RBC cast', 'Pus cell cast'], 'Nil'),
                self::choice('Crystals', ['Nil', 'Calcium oxalate', 'Uric acid', 'Triple phosphate', 'Amorphous'], 'Nil'),
            ]),
        ];
    }

    /** @return list<array<string, mixed>> */
    private static function stool(): array
    {
        return [
            ...self::section('Physical examination', [
                self::choice('Colour', ['Brown', 'Yellow', 'Green', 'Black', 'Reddish']),
                self::choice('Consistency', ['Formed', 'Semi-solid', 'Loose', 'Watery']),
                self::choice('Mucus', self::NIL, 'Nil'),
                self::choice('Blood', self::NIL, 'Nil'),
            ]),
            ...self::section('Microscopic examination (per HPF)', [
                self::choice('Pus cells', self::CELLS),
                self::choice('RBC', self::CELLS, 'Nil'),
                self::choice('Ova', ['Not found', 'Ascaris lumbricoides', 'Trichuris trichiura', 'Hookworm'], 'Not found'),
                self::choice('Protozoa', ['Not found', 'E. histolytica', 'Giardia'], 'Not found'),
            ]),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $parameters
     * @return list<array<string, mixed>>
     */
    private static function section(string $name, array $parameters): array
    {
        return array_map(fn (array $parameter): array => [...$parameter, 'section' => $name], $parameters);
    }

    /** @return array<string, mixed> */
    private static function single(string $name, LabDepartment $department, string $sample, string $unit, ?float $low, ?float $high, ?float $femaleLow = null, ?float $femaleHigh = null): array
    {
        return self::values($name, $department, $sample, [self::number($name, $unit, $low, $high, $femaleLow, $femaleHigh)]);
    }

    /**
     * @param  list<string>  $choices
     * @return array<string, mixed>
     */
    private static function reaction(string $name, LabDepartment $department, array $choices, string $sample = 'Serum'): array
    {
        return self::values($name, $department, $sample, [self::choice($name, $choices, $choices[0])]);
    }

    /**
     * @param  list<array<string, mixed>>  $parameters
     * @return array<string, mixed>
     */
    private static function values(string $name, LabDepartment $department, string $sample, array $parameters): array
    {
        return ['name' => $name, 'department' => $department, 'sample' => $sample, 'report_kind' => LabReportKind::Values, 'report_hours' => 24, 'parameters' => $parameters];
    }

    /** @return array<string, mixed> */
    private static function text(string $name, LabDepartment $department, ?string $sample, string $template): array
    {
        return ['name' => $name, 'department' => $department, 'sample' => $sample, 'report_kind' => LabReportKind::Text, 'report_hours' => 24, 'findings_template' => $template, 'parameters' => []];
    }

    /** @return array<string, mixed> */
    private static function number(string $name, ?string $unit, ?float $low = null, ?float $high = null, ?float $femaleLow = null, ?float $femaleHigh = null): array
    {
        return ['name' => $name, 'kind' => LabResultKind::Number, 'unit' => $unit, 'low' => $low, 'high' => $high, 'female_low' => $femaleLow, 'female_high' => $femaleHigh];
    }

    /**
     * @param  list<string>  $choices
     * @return array<string, mixed>
     */
    private static function choice(string $name, array $choices, ?string $normal = null): array
    {
        return ['name' => $name, 'kind' => LabResultKind::Choice, 'choices' => $choices, 'normal_text' => $normal];
    }
}
