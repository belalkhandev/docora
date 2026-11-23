<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Sections;

use App\Modules\Prescriptions\Enums\CatalogKind;
use App\Modules\Prescriptions\Models\PrescriptionRow;
use App\Modules\Prescriptions\Models\RxHistoryLifestyle;
use App\Modules\Prescriptions\Support\Duration;

final class HistoryLifestylesSection extends HistoryListSection
{
    protected function kind(): CatalogKind
    {
        return CatalogKind::Lifestyle;
    }

    protected function key(): string
    {
        return 'lifestyle';
    }

    protected function relation(): string
    {
        return 'historyLifestyles';
    }

    protected function catalogRelation(): string
    {
        return 'lifestyle';
    }

    protected function model(): string
    {
        return RxHistoryLifestyle::class;
    }

    protected function foreign(): string
    {
        return 'lifestyle_id';
    }

    protected function columns(array $item, array $context): array
    {
        return [...Duration::parse($this->text($item, 'duration'))->columns(), 'note' => $this->nullable($item, 'note')];
    }

    protected function item(string $text, PrescriptionRow $row): array|string
    {
        return ['text' => $text, 'note' => $row->note ?? '', 'duration' => Duration::fromColumns($row->duration, $row->duration_type, $row->duration_text)->label()];
    }
}
