<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Sections;

use App\Modules\Prescriptions\Models\Prescription;

abstract class HistoryListSection extends CatalogListSection implements CarriesForward
{
    protected function items(array $content): array
    {
        return array_values(array_filter(
            $content['history'][$this->key()] ?? [],
            fn (array $item): bool => trim((string) ($item['text'] ?? '')) !== '',
        ));
    }

    protected function wrap(Prescription $prescription, array $items): array
    {
        return ['history' => [$this->key() => $items]];
    }

    protected function text(array $item, string $field): string
    {
        return trim((string) ($item[$field] ?? ''));
    }

    protected function nullable(array $item, string $field): ?string
    {
        return $this->text($item, $field) ?: null;
    }
}
