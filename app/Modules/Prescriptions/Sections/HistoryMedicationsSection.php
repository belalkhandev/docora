<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Sections;

use App\Modules\Prescriptions\Enums\CatalogKind;
use App\Modules\Prescriptions\Models\Prescription;
use App\Modules\Prescriptions\Models\RxHistoryMedication;
use App\Modules\Prescriptions\Repositories\CatalogRepository;
use App\Modules\Prescriptions\Repositories\DrugRepository;
use App\Modules\Prescriptions\Support\Duration;

final readonly class HistoryMedicationsSection implements CarriesForward
{
    public function __construct(private DrugRepository $drugs, private CatalogRepository $catalog) {}

    public function relations(): array
    {
        return ['historyMedications.drug', 'historyMedications.frequency', 'historyMedications.instruction'];
    }

    public function write(Prescription $prescription, array $content): void
    {
        RxHistoryMedication::query()->where('prescription_id', $prescription->id)->delete();

        $items = array_values(array_filter(
            $content['history']['medications'] ?? [],
            fn (array $item): bool => trim((string) ($item['text'] ?? '')) !== '',
        ));

        if ($items === []) {
            return;
        }

        $drugs = $this->drugs->resolve($prescription->doctor_id, array_map(fn (array $item): array => ['name' => $item['text']], $items));
        $frequencies = $this->catalog->resolve(CatalogKind::Frequency, $prescription->doctor_id, array_column($items, 'frequency'));
        $instructions = $this->catalog->resolve(CatalogKind::Instruction, $prescription->doctor_id, array_column($items, 'instruction'));

        RxHistoryMedication::query()->insert(array_map(fn (array $item, int $position): array => [
            'prescription_id' => $prescription->id,
            'position' => $position,
            'drug_id' => $drugs[$this->key($item['text'])],
            'frequency_id' => $frequencies[$this->key($item['frequency'] ?? '')] ?? null,
            'instruction_id' => $instructions[$this->key($item['instruction'] ?? '')] ?? null,
            ...Duration::parse((string) ($item['duration'] ?? ''))->columns(),
            'status' => ($item['status'] ?? '') === 'past' ? 'past' : 'current',
            'note' => trim((string) ($item['note'] ?? '')) ?: null,
        ], $items, array_keys($items)));
    }

    public function read(Prescription $prescription): array
    {
        return ['history' => ['medications' => $prescription->historyMedications->map(fn (RxHistoryMedication $row): array => [
            'text' => $row->drug->display_name,
            'note' => $row->note ?? '',
            'frequency' => $row->frequency?->label() ?? '',
            'instruction' => $row->instruction?->label() ?? '',
            'duration' => Duration::fromColumns($row->duration, $row->duration_type, $row->duration_text)->label(),
            'status' => $row->status,
        ])->all()]];
    }

    private function key(mixed $value): string
    {
        return mb_strtolower(trim(mb_substr(trim((string) $value), 0, 300)));
    }
}
