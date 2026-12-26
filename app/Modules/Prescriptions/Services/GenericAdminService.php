<?php

namespace App\Modules\Prescriptions\Services;

use App\Modules\Organizations\Jobs\OrgDrugFanout;
use App\Modules\Prescriptions\Data\GenericInputData;
use App\Modules\Prescriptions\Models\Drug;
use App\Modules\Prescriptions\Models\DrugGeneric;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Mews\Purifier\Facades\Purifier;

/**
 * Generic medicines with the clinical text doctors read: indications, contraindications, side effects and so on.
 */
final class GenericAdminService
{
    public function paginate(?string $search, int $page, int $perPage = 25): LengthAwarePaginator
    {
        $like = '%'.addcslashes(trim((string) $search), '%_\\').'%';

        $generics = DrugGeneric::query()
            ->when(filled($search), fn ($query) => $query->where('name', 'like', $like))
            ->orderBy('name')
            ->paginate($perPage, ['*'], 'page', $page);

        $brands = Drug::query()->whereIn('generic', $generics->pluck('name'))->groupBy('generic')->selectRaw('generic, COUNT(*) as total')->pluck('total', 'generic')
            ->mapWithKeys(fn ($total, string $name): array => [mb_strtolower($name) => (int) $total]);

        return $generics->through(fn (DrugGeneric $generic): array => [
            'id' => $generic->id,
            'name' => $generic->name,
            'classes' => $generic->classes ?? [],
            'sections' => (object) ($generic->sections ?? []),
            'brands' => $brands[mb_strtolower($generic->name)] ?? 0,
        ]);
    }

    public function save(?int $id, GenericInputData $data): DrugGeneric
    {
        $generic = $id === null ? new DrugGeneric : DrugGeneric::query()->findOrFail($id);
        $name = trim($data->name);

        if (DrugGeneric::query()->where('name', $name)->when($id, fn ($query) => $query->whereKeyNot($id))->exists()) {
            throw ValidationException::withMessages(['name' => __('prescriptions::catalog.generic_exists')]);
        }

        if ($generic->exists && $generic->name !== $name && $this->hasBrands($generic)) {
            throw ValidationException::withMessages(['name' => __('prescriptions::catalog.generic_rename')]);
        }

        $classes = array_values(array_unique(array_filter(array_map(trim(...), $data->classes))));
        $sections = [];

        foreach (DrugGeneric::SECTIONS as $section) {
            $html = trim((string) Purifier::clean((string) ($data->sections[$section] ?? '')));

            if ($html !== '') {
                $sections[$section] = $html;
            }
        }

        DB::transaction(function () use ($generic, $name, $classes, $sections): void {
            $changed = $generic->exists && ($generic->classes ?? []) !== $classes;
            $generic->fill(['name' => $name, 'classes' => $classes, 'sections' => $sections])->save();

            if ($changed) {
                $this->giveBrands($name, $classes);
            }
        });

        return $generic;
    }

    /**
     * One by one, so devices hear of it: the classes are what an allergy warning is matched against.
     *
     * @param  list<string>  $classes
     */
    private function giveBrands(string $name, array $classes): void
    {
        $organizations = [];

        Drug::query()->where('generic', $name)->chunkById(500, function (Collection $drugs) use ($classes, &$organizations): void {
            foreach ($drugs as $drug) {
                $drug->update(['classes' => $classes]);

                if ($drug->organization_id !== null) {
                    $organizations[$drug->organization_id][] = $drug->id;
                }
            }
        });

        foreach ($organizations as $organizationId => $ids) {
            OrgDrugFanout::dispatch($organizationId, 'upsert', $ids)->afterCommit();
        }
    }

    public function delete(int $id): void
    {
        $generic = DrugGeneric::query()->findOrFail($id);

        if ($this->hasBrands($generic)) {
            throw ValidationException::withMessages(['item' => __('prescriptions::catalog.generic_delete')]);
        }

        $generic->delete();
    }

    private function hasBrands(DrugGeneric $generic): bool
    {
        return Drug::query()->where('generic', $generic->name)->exists();
    }
}
