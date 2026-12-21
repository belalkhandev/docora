<?php

namespace App\Modules\Prescriptions\Sections;

interface SpecialtyPackSection extends PrescriptionSection
{
    public function pack(): string;
}
