<?php

declare(strict_types=1);

namespace App\Modules\Doctors\Support;

final class DegreeList
{
    public const array COMMON = [
        'MBBS',
        'BDS',
        'MBBS (DU)',
        'MD (Medicine)',
        'MD (Cardiology)',
        'MD (Neurology)',
        'MD (Paediatrics)',
        'MD (Dermatology)',
        'MD (Psychiatry)',
        'MD (Radiology & Imaging)',
        'MD (Nephrology)',
        'MD (Gastroenterology)',
        'MD (Endocrinology)',
        'MD (Pulmonology)',
        'MD (Haematology)',
        'MD (Oncology)',
        'MD (Rheumatology)',
        'MD (Critical Care Medicine)',
        'MD (Physical Medicine)',
        'MS (General Surgery)',
        'MS (Orthopaedic Surgery)',
        'MS (Urology)',
        'MS (Neurosurgery)',
        'MS (Ophthalmology)',
        'MS (Otolaryngology)',
        'MS (Obstetrics & Gynaecology)',
        'MS (Paediatric Surgery)',
        'MS (Cardiac Surgery)',
        'MS (Thoracic Surgery)',
        'MS (Plastic Surgery)',
        'FCPS (Medicine)',
        'FCPS (Surgery)',
        'FCPS (Paediatrics)',
        'FCPS (Obstetrics & Gynaecology)',
        'FCPS (Cardiology)',
        'FCPS (Radiology)',
        'FCPS (Ophthalmology)',
        'FCPS (Otolaryngology)',
        'FCPS (Orthopaedics)',
        'FCPS (Psychiatry)',
        'FCPS (Dermatology & Venereology)',
        'FCPS (Anaesthesiology)',
        'FCPS (Neurology)',
        'FCPS (Urology)',
        'MRCP',
        'MRCS',
        'MRCOG',
        'MRCPCH',
        'FRCS',
        'FRCP',
        'FRCOG',
        'FACS',
        'DCH',
        'DGO',
        'DMU',
        'DDV',
        'DLO',
        'DO',
        'DA',
        'DTCD',
        'D-Card',
        'MCPS',
        'MPH',
        'MSc (Clinical Nutrition)',
        'PhD',
        'BCS (Health)',
        'CCD (Diabetology)',
        'Fellowship (Interventional Cardiology)',
        'Fellowship (Laparoscopic Surgery)',
    ];

    /** @return list<string> */
    public static function split(string $degrees): array
    {
        $parts = preg_split('/,(?![^()]*\))/', $degrees) ?: [];
        $names = [];

        foreach ($parts as $part) {
            $name = trim((string) preg_replace('/\s+/', ' ', $part));

            if ($name !== '' && ! in_array(mb_strtolower($name), array_map('mb_strtolower', $names), true)) {
                $names[] = $name;
            }
        }

        return $names;
    }
}
