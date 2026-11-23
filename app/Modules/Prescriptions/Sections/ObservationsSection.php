<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Sections;

use App\Modules\Prescriptions\Enums\CatalogKind;
use App\Modules\Prescriptions\Models\PrescriptionObservation;
use App\Modules\Prescriptions\Models\PrescriptionRow;

final class ObservationsSection extends CatalogListSection
{
    protected function kind(): CatalogKind
    {
        return CatalogKind::Observation;
    }

    protected function key(): string
    {
        return 'observations';
    }

    protected function relation(): string
    {
        return 'observations';
    }

    protected function catalogRelation(): string
    {
        return 'observation';
    }

    protected function model(): string
    {
        return PrescriptionObservation::class;
    }

    protected function foreign(): string
    {
        return 'observation_id';
    }

    protected function columns(array $item, array $context): array
    {
        return ['note' => $this->blank($item['note'] ?? null)];
    }

    protected function item(string $text, PrescriptionRow $row): array|string
    {
        return ['text' => $text, 'note' => $row->note ?? ''];
    }
}
