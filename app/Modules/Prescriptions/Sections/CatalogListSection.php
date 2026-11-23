<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Sections;

use App\Modules\Prescriptions\Enums\CatalogKind;
use App\Modules\Prescriptions\Models\Prescription;
use App\Modules\Prescriptions\Models\PrescriptionRow;
use App\Modules\Prescriptions\Repositories\CatalogRepository;

abstract class CatalogListSection implements PrescriptionSection
{
    public function __construct(protected readonly CatalogRepository $catalog) {}

    abstract protected function kind(): CatalogKind;

    abstract protected function key(): string;

    abstract protected function relation(): string;

    abstract protected function catalogRelation(): string;

    abstract protected function model(): string;

    abstract protected function foreign(): string;

    abstract protected function columns(array $item, array $context): array;

    abstract protected function item(string $text, PrescriptionRow $row): array|string;

    public function relations(): array
    {
        return ["{$this->relation()}.{$this->catalogRelation()}"];
    }

    public function write(Prescription $prescription, array $content): void
    {
        $items = $this->items($content);
        $this->model()::query()->where('prescription_id', $prescription->id)->delete();

        if ($items === []) {
            return;
        }

        $ids = $this->catalog->resolve($this->kind(), $prescription->doctor_id, array_column($items, 'text'));
        $context = $this->context($prescription, $items);

        $this->model()::query()->insert(array_map(fn (array $item, int $position): array => [
            'prescription_id' => $prescription->id,
            'position' => $position,
            $this->foreign() => $ids[mb_strtolower(trim((string) $item['text']))],
            ...$this->columns($item, $context),
        ], $items, array_keys($items)));
    }

    public function read(Prescription $prescription): array
    {
        return $this->wrap($prescription, $prescription->{$this->relation()}
            ->map(fn (PrescriptionRow $row): array|string => $this->item($row->{$this->catalogRelation()}->label(), $row))
            ->all());
    }

    protected function context(Prescription $prescription, array $items): array
    {
        return [];
    }

    protected function items(array $content): array
    {
        return array_values(array_filter($content[$this->key()] ?? [], fn (array $item): bool => trim((string) ($item['text'] ?? '')) !== ''));
    }

    protected function wrap(Prescription $prescription, array $items): array
    {
        return [$this->key() => $items];
    }

    protected function blank(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
