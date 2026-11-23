<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Sections;

use App\Modules\Prescriptions\Enums\CatalogKind;
use App\Modules\Prescriptions\Models\PrescriptionInvestigation;
use App\Modules\Prescriptions\Models\PrescriptionRow;

final class InvestigationsSection extends CatalogListSection
{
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
        return 'investigations';
    }

    protected function catalogRelation(): string
    {
        return 'investigation';
    }

    protected function model(): string
    {
        return PrescriptionInvestigation::class;
    }

    protected function foreign(): string
    {
        return 'investigation_id';
    }

    protected function columns(array $item, array $context): array
    {
        return ['instruction' => $this->blank($item['instruction'] ?? null)];
    }

    protected function item(string $text, PrescriptionRow $row): array|string
    {
        return ['text' => $text, 'instruction' => $row->instruction ?? ''];
    }
}
