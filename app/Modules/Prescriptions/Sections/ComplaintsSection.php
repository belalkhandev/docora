<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Sections;

use App\Modules\Prescriptions\Enums\CatalogKind;
use App\Modules\Prescriptions\Models\PrescriptionComplaint;
use App\Modules\Prescriptions\Models\PrescriptionRow;
use App\Modules\Prescriptions\Support\Duration;

final class ComplaintsSection extends CatalogListSection
{
    protected function kind(): CatalogKind
    {
        return CatalogKind::Complaint;
    }

    protected function key(): string
    {
        return 'complaints';
    }

    protected function relation(): string
    {
        return 'complaints';
    }

    protected function catalogRelation(): string
    {
        return 'complaint';
    }

    protected function model(): string
    {
        return PrescriptionComplaint::class;
    }

    protected function foreign(): string
    {
        return 'complaint_id';
    }

    protected function columns(array $item, array $context): array
    {
        return [...Duration::parse((string) ($item['duration'] ?? ''))->columns(), 'note' => $this->blank($item['note'] ?? null)];
    }

    protected function item(string $text, PrescriptionRow $row): array|string
    {
        return ['text' => $text, 'duration' => Duration::fromColumns($row->duration, $row->duration_type, $row->duration_text)->label(), 'note' => $row->note ?? ''];
    }
}
