<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Sections;

use App\Modules\Prescriptions\Enums\CatalogKind;
use App\Modules\Prescriptions\Models\Prescription;
use App\Modules\Prescriptions\Models\PrescriptionRow;
use App\Modules\Prescriptions\Models\RxHistoryInvestigation;

final class HistoryInvestigationsSection extends HistoryListSection
{
    public function relations(): array
    {
        return ['historyInvestigations.investigation', 'historyInvestigations.unit'];
    }

    protected function kind(): CatalogKind
    {
        return CatalogKind::Investigation;
    }

    protected function key(): string
    {
        return 'investigations';
    }

    protected function relation(): string
    {
        return 'historyInvestigations';
    }

    protected function catalogRelation(): string
    {
        return 'investigation';
    }

    protected function model(): string
    {
        return RxHistoryInvestigation::class;
    }

    protected function foreign(): string
    {
        return 'investigation_id';
    }

    protected function context(Prescription $prescription, array $items): array
    {
        return ['units' => $this->catalog->resolve(CatalogKind::Unit, $prescription->doctor_id, array_map(fn (array $item): string => $this->text($item, 'unit'), $items))];
    }

    protected function columns(array $item, array $context): array
    {
        return [
            'performed_on' => $this->nullable($item, 'date'),
            'result_value' => $this->nullable($item, 'result'),
            'result_number' => is_numeric($this->text($item, 'result')) ? $this->text($item, 'result') : null,
            'unit_id' => $context['units'][mb_strtolower($this->text($item, 'unit'))] ?? null,
            'note' => $this->nullable($item, 'note'),
        ];
    }

    protected function item(string $text, PrescriptionRow $row): array|string
    {
        return [
            'text' => $text,
            'note' => $row->note ?? '',
            'date' => $row->performed_on?->toDateString() ?? '',
            'result' => $row->result_value ?? '',
            'unit' => $row->unit?->label() ?? '',
        ];
    }
}
