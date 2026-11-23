<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Sections;

use App\Modules\Prescriptions\Enums\CatalogKind;
use App\Modules\Prescriptions\Models\PrescriptionRow;
use App\Modules\Prescriptions\Models\RxHistorySurgery;

final class HistorySurgeriesSection extends HistoryListSection
{
    protected function kind(): CatalogKind
    {
        return CatalogKind::Surgery;
    }

    protected function key(): string
    {
        return 'surgeries';
    }

    protected function relation(): string
    {
        return 'historySurgeries';
    }

    protected function catalogRelation(): string
    {
        return 'surgery';
    }

    protected function model(): string
    {
        return RxHistorySurgery::class;
    }

    protected function foreign(): string
    {
        return 'surgery_id';
    }

    protected function columns(array $item, array $context): array
    {
        return ['performed_on' => $this->nullable($item, 'date'), 'note' => $this->nullable($item, 'note')];
    }

    protected function item(string $text, PrescriptionRow $row): array|string
    {
        return ['text' => $text, 'note' => $row->note ?? '', 'date' => $row->performed_on?->toDateString() ?? ''];
    }
}
