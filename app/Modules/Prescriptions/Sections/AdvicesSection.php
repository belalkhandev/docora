<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Sections;

use App\Modules\Prescriptions\Enums\CatalogKind;
use App\Modules\Prescriptions\Models\PrescriptionAdvice;
use App\Modules\Prescriptions\Models\PrescriptionRow;

final class AdvicesSection extends CatalogListSection
{
    protected function kind(): CatalogKind
    {
        return CatalogKind::Advice;
    }

    protected function key(): string
    {
        return 'advices';
    }

    protected function relation(): string
    {
        return 'advices';
    }

    protected function catalogRelation(): string
    {
        return 'advice';
    }

    protected function model(): string
    {
        return PrescriptionAdvice::class;
    }

    protected function foreign(): string
    {
        return 'advice_id';
    }

    protected function items(array $content): array
    {
        return array_map(
            fn (string $text): array => ['text' => $text],
            array_values(array_filter(array_map(fn (mixed $text): string => trim((string) $text), $content['advices'] ?? []))),
        );
    }

    protected function columns(array $item, array $context): array
    {
        return [];
    }

    protected function item(string $text, PrescriptionRow $row): array|string
    {
        return $text;
    }
}
