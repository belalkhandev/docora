<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Sections;

use App\Modules\Prescriptions\Enums\CatalogKind;
use App\Modules\Prescriptions\Models\PrescriptionRow;
use App\Modules\Prescriptions\Models\RxHistoryAllergy;

final class HistoryAllergiesSection extends HistoryListSection
{
    protected function kind(): CatalogKind
    {
        return CatalogKind::Allergy;
    }

    protected function key(): string
    {
        return 'allergies';
    }

    protected function relation(): string
    {
        return 'historyAllergies';
    }

    protected function catalogRelation(): string
    {
        return 'allergy';
    }

    protected function model(): string
    {
        return RxHistoryAllergy::class;
    }

    protected function foreign(): string
    {
        return 'allergy_id';
    }

    protected function columns(array $item, array $context): array
    {
        return ['severity' => $this->nullable($item, 'severity'), 'note' => $this->nullable($item, 'note')];
    }

    protected function item(string $text, PrescriptionRow $row): array|string
    {
        return ['text' => $text, 'note' => $row->note ?? '', 'severity' => $row->severity ?? ''];
    }
}
