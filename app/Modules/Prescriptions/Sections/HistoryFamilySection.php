<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Sections;

use App\Modules\Prescriptions\Enums\CatalogKind;
use App\Modules\Prescriptions\Models\PrescriptionRow;
use App\Modules\Prescriptions\Models\RxHistoryFamily;

final class HistoryFamilySection extends HistoryListSection
{
    protected function kind(): CatalogKind
    {
        return CatalogKind::Diagnosis;
    }

    protected function key(): string
    {
        return 'family';
    }

    protected function relation(): string
    {
        return 'historyFamily';
    }

    protected function catalogRelation(): string
    {
        return 'diagnosis';
    }

    protected function model(): string
    {
        return RxHistoryFamily::class;
    }

    protected function foreign(): string
    {
        return 'diagnosis_id';
    }

    protected function columns(array $item, array $context): array
    {
        return ['relation' => $this->nullable($item, 'relation'), 'note' => $this->nullable($item, 'note')];
    }

    protected function item(string $text, PrescriptionRow $row): array|string
    {
        return ['text' => $text, 'note' => $row->note ?? '', 'relation' => $row->relation ?? ''];
    }
}
