<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Sections;

use App\Modules\Prescriptions\Enums\CatalogKind;
use App\Modules\Prescriptions\Models\PrescriptionDiagnosis;
use App\Modules\Prescriptions\Models\PrescriptionRow;

final class DiagnosesSection extends CatalogListSection
{
    protected function kind(): CatalogKind
    {
        return CatalogKind::Diagnosis;
    }

    protected function key(): string
    {
        return 'diagnoses';
    }

    protected function relation(): string
    {
        return 'diagnoses';
    }

    protected function catalogRelation(): string
    {
        return 'diagnosis';
    }

    protected function model(): string
    {
        return PrescriptionDiagnosis::class;
    }

    protected function foreign(): string
    {
        return 'diagnosis_id';
    }

    protected function columns(array $item, array $context): array
    {
        return ['certainty' => $item['certainty'] ?? 'confirmed'];
    }

    protected function item(string $text, PrescriptionRow $row): array|string
    {
        return ['text' => $text, 'certainty' => $row->certainty];
    }
}
