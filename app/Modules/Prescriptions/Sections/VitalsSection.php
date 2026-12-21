<?php

namespace App\Modules\Prescriptions\Sections;

use App\Modules\Prescriptions\Models\Prescription;
use App\Modules\Prescriptions\Models\PrescriptionVital;
use App\Modules\Prescriptions\Support\VitalsRow;

final class VitalsSection implements PrescriptionSection
{
    public function relations(): array
    {
        return ['vitals'];
    }

    public function write(Prescription $prescription, array $content): void
    {
        PrescriptionVital::query()->where('prescription_id', $prescription->id)->delete();

        $columns = VitalsRow::columns($content['vitals'] ?? []);

        if ($columns !== null) {
            PrescriptionVital::query()->insert(['prescription_id' => $prescription->id, ...$columns]);
        }
    }

    public function read(Prescription $prescription): array
    {
        return $prescription->vitals === null ? [] : ['vitals' => VitalsRow::typed($prescription->vitals)];
    }
}
