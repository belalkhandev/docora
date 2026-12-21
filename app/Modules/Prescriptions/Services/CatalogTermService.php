<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Services;

use App\Modules\Prescriptions\Data\CatalogTermInputData;
use App\Modules\Prescriptions\Enums\CatalogKind;
use App\Modules\Prescriptions\Models\Catalog\CatalogItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The lists doctors pick from while writing. An organization works only with what it added itself; a null organization
 * is the system administrator, who works with every item and can open one to everyone.
 */
final class CatalogTermService
{
    public function paginate(CatalogKind $kind, ?int $organizationId, ?string $search, int $page, ?string $owner = null, int $perPage = 25): LengthAwarePaginator
    {
        $needle = '%'.addcslashes(trim((string) $search), '%_\\').'%';

        $items = $kind->model()::query()
            ->with(['doctor', 'organization', 'addedByDoctor', 'addedByOrganization'])
            ->when($organizationId, fn (Builder $query, int $id) => $query->fromOrganization($id))
            ->when($owner, fn (Builder $query, string $value) => $query->ownedBy($value))
            ->when(filled($search), fn (Builder $query) => $query->where(fn (Builder $inner) => $inner->where('en', 'like', $needle)->orWhere('bn', 'like', $needle)))
            ->orderByRaw('COALESCE(en, bn)')
            ->orderBy('id')
            ->paginate($perPage, ['*'], 'page', $page);

        $uses = $this->uses($kind, $items->getCollection()->modelKeys());

        return $items->through(fn (CatalogItem $item): array => ['id' => $item->id, 'en' => $item->en, 'bn' => $item->bn, 'uses' => $uses[$item->id] ?? 0, 'owner' => $item->ownership()]);
    }

    public function create(CatalogKind $kind, ?int $organizationId, CatalogTermInputData $data): CatalogItem
    {
        $names = $this->names($data);
        $this->assertUnique($kind, null, $organizationId, $names);

        return $kind->model()::query()->create([...$names, 'organization_id' => $organizationId, 'is_sanitized' => true]);
    }

    public function update(CatalogKind $kind, ?int $organizationId, int $id, CatalogTermInputData $data): CatalogItem
    {
        $item = $this->owned($kind, $organizationId)->findOrFail($id);
        $names = $this->names($data);

        if (($names['en'] ?? $names['bn']) !== $item->label() && $this->uses($kind, [$item->id]) !== []) {
            throw ValidationException::withMessages([$item->en === null ? 'bn' : 'en' => __('prescriptions::catalog.used_rename')]);
        }

        $this->assertUnique($kind, $item->doctor_id, $item->organization_id, $names, $item->id);
        $item->update([...$names, 'is_sanitized' => true]);

        return $item;
    }

    /** Opens an item a doctor or an organization added to every doctor. */
    public function openToEveryone(CatalogKind $kind, int $id): CatalogItem
    {
        return DB::transaction(function () use ($kind, $id): CatalogItem {
            $item = $kind->model()::query()->lockForUpdate()->findOrFail($id);

            if (! $item->isForEveryone()) {
                $this->assertUnique($kind, null, null, ['en' => $item->en, 'bn' => $item->bn], $item->id, 'item');
                $item->openToEveryone();
            }

            return $item;
        });
    }

    public function delete(CatalogKind $kind, ?int $organizationId, int $id): string
    {
        return DB::transaction(function () use ($kind, $organizationId, $id): string {
            $item = $this->owned($kind, $organizationId)->lockForUpdate()->findOrFail($id);

            if ($this->uses($kind, [$item->id]) !== []) {
                throw ValidationException::withMessages(['item' => __('prescriptions::catalog.used_delete')]);
            }

            $item->delete();

            return $item->label();
        });
    }

    /**
     * @param  list<int>  $ids
     * @return array<int, int> item id => how many prescription lines point to it, only for items in use
     */
    private function uses(CatalogKind $kind, array $ids): array
    {
        $uses = [];

        foreach ($ids === [] ? [] : $kind->usages() as [$table, $column]) {
            $counts = DB::table($table)->whereIn($column, $ids)->groupBy($column)->selectRaw("{$column} as item_id, COUNT(*) as total")->pluck('total', 'item_id');

            foreach ($counts as $id => $total) {
                $uses[(int) $id] = ($uses[(int) $id] ?? 0) + (int) $total;
            }
        }

        return $uses;
    }

    private function owned(CatalogKind $kind, ?int $organizationId): Builder
    {
        return $kind->model()::query()->when($organizationId, fn (Builder $query, int $id) => $query->where('organization_id', $id));
    }

    /** @param  array{en: string|null, bn: string|null}  $names */
    private function assertUnique(CatalogKind $kind, ?int $doctorId, ?int $organizationId, array $names, ?int $exceptId = null, ?string $errorField = null): void
    {
        foreach (array_filter($names) as $field => $name) {
            $taken = $kind->model()::query()
                ->where(fn (Builder $query) => $query
                    ->where(fn (Builder $everyone) => $everyone->whereNull('doctor_id')->whereNull('organization_id'))
                    ->when($doctorId, fn (Builder $inner, int $id) => $inner->orWhere('doctor_id', $id))
                    ->when($organizationId, fn (Builder $inner, int $id) => $inner->orWhere('organization_id', $id)))
                ->where($field, $name)
                ->when($exceptId, fn (Builder $query, int $id) => $query->whereKeyNot($id))
                ->exists();

            if ($taken) {
                throw ValidationException::withMessages([$errorField ?? $field => __('prescriptions::catalog.exists')]);
            }
        }
    }

    /** @return array{en: string|null, bn: string|null} */
    private function names(CatalogTermInputData $data): array
    {
        return [
            'en' => filled($data->en) ? trim($data->en) : null,
            'bn' => filled($data->bn) ? trim($data->bn) : null,
        ];
    }
}
