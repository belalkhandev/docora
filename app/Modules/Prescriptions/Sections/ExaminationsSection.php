<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Sections;

use App\Modules\Prescriptions\Enums\CatalogKind;
use App\Modules\Prescriptions\Models\PrescriptionExamination;
use App\Modules\Prescriptions\Models\PrescriptionRow;

final class ExaminationsSection extends CatalogListSection
{
    protected function kind(): CatalogKind
    {
        return CatalogKind::Examination;
    }

    protected function key(): string
    {
        return 'examinations';
    }

    protected function relation(): string
    {
        return 'examinations';
    }

    protected function catalogRelation(): string
    {
        return 'examination';
    }

    protected function model(): string
    {
        return PrescriptionExamination::class;
    }

    protected function foreign(): string
    {
        return 'examination_id';
    }

    protected function columns(array $item, array $context): array
    {
        return ['value' => $this->blank($item['value'] ?? null)];
    }

    protected function item(string $text, PrescriptionRow $row): array|string
    {
        return ['text' => $text, 'value' => $row->value ?? ''];
    }
}
