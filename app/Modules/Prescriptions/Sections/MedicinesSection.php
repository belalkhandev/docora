<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Sections;

use App\Modules\Prescriptions\Enums\CatalogKind;
use App\Modules\Prescriptions\Models\Prescription;
use App\Modules\Prescriptions\Models\PrescriptionMedicine;
use App\Modules\Prescriptions\Models\PrescriptionMedicineDosage;
use App\Modules\Prescriptions\Repositories\CatalogRepository;
use App\Modules\Prescriptions\Repositories\DrugRepository;
use App\Modules\Prescriptions\Support\Duration;

final readonly class MedicinesSection implements PrescriptionSection
{
    public function __construct(private DrugRepository $drugs, private CatalogRepository $catalog) {}

    public function relations(): array
    {
        return ['medicines.drug', 'medicines.dosages.frequency', 'medicines.dosages.instruction'];
    }

    public function write(Prescription $prescription, array $content): void
    {
        PrescriptionMedicine::query()->where('prescription_id', $prescription->id)->delete();

        $medicines = array_values($content['medicines'] ?? []);

        if ($medicines === []) {
            return;
        }

        $steps = array_merge(...array_map(fn (array $medicine): array => array_values($medicine['steps'] ?? []), $medicines));
        $drugs = $this->drugs->resolve($prescription->doctor_id, $medicines);
        $frequencies = $this->catalog->resolve(CatalogKind::Frequency, $prescription->doctor_id, array_column($steps, 'frequency'));
        $instructions = $this->catalog->resolve(CatalogKind::Instruction, $prescription->doctor_id, array_column($steps, 'instruction'));

        $dosages = [];

        foreach ($medicines as $position => $medicine) {
            $row = PrescriptionMedicine::query()->create([
                'prescription_id' => $prescription->id,
                'position' => $position,
                'drug_id' => $drugs[$this->key($medicine['name'])],
                'note' => trim((string) ($medicine['note'] ?? '')) ?: null,
            ]);

            foreach (array_values($medicine['steps'] ?? []) as $index => $step) {
                $dosages[] = [
                    'prescription_medicine_id' => $row->id,
                    'position' => $index,
                    'frequency_id' => $frequencies[$this->key($step['frequency'] ?? '')] ?? null,
                    'instruction_id' => $instructions[$this->key($step['instruction'] ?? '')] ?? null,
                    ...Duration::parse((string) ($step['duration'] ?? ''))->columns(),
                ];
            }
        }

        if ($dosages !== []) {
            PrescriptionMedicineDosage::query()->insert($dosages);
        }
    }

    public function read(Prescription $prescription): array
    {
        return ['medicines' => $prescription->medicines->map(fn (PrescriptionMedicine $medicine): array => [
            'name' => $medicine->drug->display_name,
            'generic' => $medicine->drug->generic,
            'form' => $medicine->drug->form,
            'note' => $medicine->note ?? '',
            'custom' => $medicine->drug->isCustom(),
            'steps' => $medicine->dosages->map(fn (PrescriptionMedicineDosage $dosage): array => [
                'frequency' => $dosage->frequency?->label() ?? '',
                'instruction' => $dosage->instruction?->label() ?? '',
                'duration' => Duration::fromColumns($dosage->duration, $dosage->duration_type, $dosage->duration_text)->label(),
            ])->all(),
        ])->all()];
    }

    private function key(mixed $value): string
    {
        return mb_strtolower(trim(mb_substr(trim((string) $value), 0, 300)));
    }
}
