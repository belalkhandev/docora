<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Sections;

use App\Modules\Prescriptions\Models\Prescription;

interface PrescriptionSection
{
    public function relations(): array;

    public function write(Prescription $prescription, array $content): void;

    public function read(Prescription $prescription): array;
}
