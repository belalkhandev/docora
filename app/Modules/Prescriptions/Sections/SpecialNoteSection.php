<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Sections;

use App\Modules\Prescriptions\Models\Prescription;
use App\Modules\Prescriptions\Models\PrescriptionSpecialNote;

final class SpecialNoteSection implements PrescriptionSection
{
    public function relations(): array
    {
        return ['specialNote'];
    }

    public function write(Prescription $prescription, array $content): void
    {
        PrescriptionSpecialNote::query()->where('prescription_id', $prescription->id)->delete();

        $note = trim((string) ($content['specialNote'] ?? ''));

        if ($note !== '') {
            PrescriptionSpecialNote::query()->insert(['prescription_id' => $prescription->id, 'note' => $note]);
        }
    }

    public function read(Prescription $prescription): array
    {
        return ['specialNote' => $prescription->specialNote?->note ?? ''];
    }
}
