<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Sections;

use App\Modules\Prescriptions\Models\Prescription;
use App\Modules\Prescriptions\Models\PrescriptionCustomItem;

final class CustomSection implements PrescriptionSection
{
    public function relations(): array
    {
        return ['customItems'];
    }

    public function write(Prescription $prescription, array $content): void
    {
        PrescriptionCustomItem::query()->where('prescription_id', $prescription->id)->delete();

        $rows = [];

        foreach ($content['custom'] ?? [] as $section => $items) {
            foreach ($items as $item) {
                $rows[] = [
                    'prescription_id' => $prescription->id,
                    'position' => count($rows),
                    'section' => $section,
                    'text' => $item['text'],
                    'duration' => trim((string) ($item['duration'] ?? '')) ?: null,
                    'note' => trim((string) ($item['note'] ?? '')) ?: null,
                ];
            }
        }

        if ($rows !== []) {
            PrescriptionCustomItem::query()->insert($rows);
        }
    }

    public function read(Prescription $prescription): array
    {
        $custom = [];

        foreach ($prescription->customItems as $row) {
            $custom[$row->section][] = ['text' => $row->text, 'duration' => $row->duration ?? '', 'note' => $row->note ?? ''];
        }

        return ['custom' => $custom];
    }
}
