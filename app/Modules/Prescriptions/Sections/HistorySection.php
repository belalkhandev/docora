<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Sections;

use App\Modules\Prescriptions\Models\Prescription;
use App\Modules\Prescriptions\Models\PrescriptionHistoryItem;
use App\Modules\Prescriptions\Support\RxDefaults;

final class HistorySection implements PrescriptionSection
{
    public function relations(): array
    {
        return ['historyItems'];
    }

    public function write(Prescription $prescription, array $content): void
    {
        PrescriptionHistoryItem::query()->where('prescription_id', $prescription->id)->delete();

        $rows = [];

        foreach ($content['history'] ?? [] as $kind => $items) {
            foreach ($items as $item) {
                $rows[] = [
                    'prescription_id' => $prescription->id,
                    'position' => count($rows),
                    'kind' => $kind,
                    'name' => $item['text'],
                    'note' => trim((string) ($item['note'] ?? '')) ?: null,
                ];
            }
        }

        if ($rows !== []) {
            PrescriptionHistoryItem::query()->insert($rows);
        }
    }

    public function read(Prescription $prescription): array
    {
        $history = RxDefaults::content()['history'];

        foreach ($prescription->historyItems as $row) {
            $history[$row->kind][] = ['text' => $row->name, 'note' => $row->note ?? ''];
        }

        return ['history' => $history];
    }
}
