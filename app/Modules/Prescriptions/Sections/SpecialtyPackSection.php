<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Sections;

interface SpecialtyPackSection extends PrescriptionSection
{
    public function pack(): string;
}
