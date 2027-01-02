<?php

namespace App\Modules\Organizations\Enums;

enum LabDepartment: string
{
    case Haematology = 'haematology';
    case Biochemistry = 'biochemistry';
    case Immunology = 'immunology';
    case Hormone = 'hormone';
    case Microbiology = 'microbiology';
    case ClinicalPathology = 'clinical_pathology';
    case Histopathology = 'histopathology';
    case Imaging = 'imaging';
    case Cardiology = 'cardiology';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Immunology => 'Immunology and serology',
            self::ClinicalPathology => 'Clinical pathology',
            self::Histopathology => 'Histopathology and cytology',
            self::Imaging => 'Radiology and imaging',
            default => ucfirst($this->value),
        };
    }
}
