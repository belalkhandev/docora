<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Sections;

use App\Modules\Prescriptions\Enums\CatalogKind;
use App\Modules\Prescriptions\Models\PrescriptionRow;
use App\Modules\Prescriptions\Models\RxHistoryCondition;
use App\Modules\Prescriptions\Support\Duration;

final class HistoryConditionsSection extends HistoryListSection
{
    protected function kind(): CatalogKind
    {
        return CatalogKind::Diagnosis;
    }

    protected function key(): string
    {
        return 'conditions';
    }

    protected function relation(): string
    {
        return 'historyConditions';
    }

    protected function catalogRelation(): string
    {
        return 'diagnosis';
    }

    protected function model(): string
    {
        return RxHistoryCondition::class;
    }

    protected function foreign(): string
    {
        return 'diagnosis_id';
    }

    protected function columns(array $item, array $context): array
    {
        return [
            'kind' => in_array($item['kind'] ?? '', ['past', 'comorbidity'], true) ? $item['kind'] : 'past',
            ...Duration::parse($this->text($item, 'duration'))->columns(),
            'note' => $this->nullable($item, 'note'),
        ];
    }

    protected function item(string $text, PrescriptionRow $row): array|string
    {
        return ['text' => $text, 'note' => $row->note ?? '', 'kind' => $row->kind, 'duration' => Duration::fromColumns($row->duration, $row->duration_type, $row->duration_text)->label()];
    }
}
