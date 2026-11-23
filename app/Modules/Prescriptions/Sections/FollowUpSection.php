<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Sections;

use App\Modules\Prescriptions\Enums\CatalogKind;
use App\Modules\Prescriptions\Models\Prescription;
use App\Modules\Prescriptions\Models\PrescriptionFollowUpAdvice;
use App\Modules\Prescriptions\Models\PrescriptionRow;
use App\Modules\Prescriptions\Support\RxDefaults;

final class FollowUpSection extends CatalogListSection
{
    protected function kind(): CatalogKind
    {
        return CatalogKind::Advice;
    }

    protected function key(): string
    {
        return 'followUp';
    }

    protected function relation(): string
    {
        return 'followUpAdvices';
    }

    protected function catalogRelation(): string
    {
        return 'advice';
    }

    protected function model(): string
    {
        return PrescriptionFollowUpAdvice::class;
    }

    protected function foreign(): string
    {
        return 'advice_id';
    }

    protected function items(array $content): array
    {
        $followUp = $content['followUp'] ?? [];
        $advices = array_merge((array) ($followUp['advices'] ?? []), [$followUp['note'] ?? '']);

        return array_map(
            fn (string $text): array => ['text' => $text],
            array_values(array_unique(array_filter(array_map(fn (mixed $text): string => trim((string) $text), $advices)))),
        );
    }

    protected function wrap(Prescription $prescription, array $items): array
    {
        $date = $prescription->follow_up_date?->toDateString();

        return ['followUp' => [
            ...RxDefaults::content()['followUp'],
            'mode' => $date === null ? 'none' : 'date',
            'date' => $date ?? '',
            'advices' => $items,
        ]];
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
