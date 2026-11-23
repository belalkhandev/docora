<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Sections;

use App\Modules\Prescriptions\Models\Prescription;
use App\Modules\Prescriptions\Models\PrescriptionVital;
use App\Modules\Prescriptions\Support\RxDefaults;

final class VitalsSection implements PrescriptionSection
{
    public function relations(): array
    {
        return ['vitals'];
    }

    public function write(Prescription $prescription, array $content): void
    {
        PrescriptionVital::query()->where('prescription_id', $prescription->id)->delete();

        $rows = [];

        foreach ($content['vitals'] ?? [] as $type => $value) {
            if (trim((string) $value) !== '') {
                $rows[] = ['prescription_id' => $prescription->id, 'type' => $type, 'value' => trim((string) $value)];
            }
        }

        if ($rows !== []) {
            PrescriptionVital::query()->insert($rows);
        }
    }

    public function read(Prescription $prescription): array
    {
        return ['vitals' => [...RxDefaults::content()['vitals'], ...$prescription->vitals->pluck('value', 'type')->all()]];
    }
}
