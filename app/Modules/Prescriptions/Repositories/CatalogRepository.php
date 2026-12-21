<?php

declare(strict_types=1);

namespace App\Modules\Prescriptions\Repositories;

use App\Modules\Organizations\Services\OrganizationDirectory;
use App\Modules\Prescriptions\Enums\CatalogKind;
use App\Modules\Prescriptions\Models\Catalog\CatalogItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class CatalogRepository
{
    private const int MAX_LENGTH = 300;

    public function __construct(private readonly OrganizationDirectory $organizations) {}

    public function resolve(CatalogKind $kind, int $doctorId, array $texts, array $scope = []): array
    {
        $texts = $this->clean($texts);

        if ($texts === []) {
            return [];
        }

        $found = $this->lookup($kind, $doctorId, $texts, $scope);
        $missing = array_values(array_filter($texts, fn (string $text): bool => ! isset($found[$this->key($text)])));

        if ($missing === []) {
            return $found;
        }

        $now = now();

        $kind->model()::query()->insertOrIgnore(array_map(fn (string $text): array => [
            ...$scope,
            'en' => $this->isBangla($text) ? null : $text,
            'bn' => $this->isBangla($text) ? $text : null,
            'doctor_id' => $doctorId,
            'is_sanitized' => false,
            'created_at' => $now,
            'updated_at' => $now,
        ], $missing));

        return $this->lookup($kind, $doctorId, $texts, $scope);
    }

    public function search(CatalogKind $kind, int $doctorId, ?string $term, int $limit): array
    {
        $needle = addcslashes(trim((string) $term), '%_\\');

        return $kind->model()::query()
            ->visibleTo($doctorId, $this->organizations->termOrgIdsFor($doctorId))
            ->when($needle !== '', fn (Builder $query) => $query
                ->where(fn (Builder $inner) => $inner->where('en', 'like', "%{$needle}%")->orWhere('bn', 'like', "%{$needle}%"))
                ->orderByRaw('(en LIKE ? OR bn LIKE ?) DESC', ["{$needle}%", "{$needle}%"]))
            ->orderByRaw('CHAR_LENGTH(COALESCE(en, bn))')
            ->limit($limit)
            ->get(['id', 'en', 'bn'])
            ->map(fn (CatalogItem $item): string => $item->label())
            ->all();
    }

    private function lookup(CatalogKind $kind, int $doctorId, array $texts, array $scope): array
    {
        [$bangla, $latin] = Collection::make($texts)->partition(fn (string $text): bool => $this->isBangla($text));

        return $kind->model()::query()
            ->visibleTo($doctorId, $this->organizations->termOrgIdsFor($doctorId))
            ->where($scope)
            ->where(fn (Builder $query) => $query
                ->when($latin->isNotEmpty(), fn (Builder $inner) => $inner->orWhereIn('en', $latin->all()))
                ->when($bangla->isNotEmpty(), fn (Builder $inner) => $inner->orWhereIn('bn', $bangla->all())))
            ->orderByRaw('(doctor_id IS NULL AND organization_id IS NULL) DESC, doctor_id IS NULL DESC')
            ->get(['id', 'en', 'bn'])
            ->reduce(function (array $map, CatalogItem $item): array {
                foreach ([$item->en, $item->bn] as $value) {
                    if ($value !== null) {
                        $map[$this->key($value)] ??= $item->id;
                    }
                }

                return $map;
            }, []);
    }

    private function clean(array $texts): array
    {
        $texts = array_map(fn (mixed $text): string => mb_substr(trim((string) $text), 0, self::MAX_LENGTH), $texts);

        return array_values(array_unique(array_filter($texts, fn (string $text): bool => $text !== '')));
    }

    private function isBangla(string $text): bool
    {
        return preg_match('/\p{Bengali}/u', $text) === 1;
    }

    private function key(string $text): string
    {
        return mb_strtolower(trim($text));
    }
}
