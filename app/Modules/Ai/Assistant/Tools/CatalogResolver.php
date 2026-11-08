<?php

declare(strict_types=1);

namespace App\Modules\Ai\Assistant\Tools;

use App\Modules\Catalog\Data\AreaData;
use App\Modules\Catalog\Data\SpecialtyData;
use App\Modules\Catalog\Models\Specialty;
use App\Modules\Catalog\Services\CatalogService;

/**
 * Turns the free text a patient (or the model) says into catalog slugs, in Bangla or English.
 */
final readonly class CatalogResolver
{
    public function __construct(private CatalogService $catalog) {}

    public function specialty(string $text): ?SpecialtyData
    {
        $needle = $this->norm($text);

        if ($needle === '') {
            return null;
        }

        $all = $this->catalog->specialties();

        foreach ($all as $specialty) {
            if ($specialty->slug === $needle || $this->norm($specialty->name) === $needle) {
                return $specialty;
            }
        }

        foreach ($all as $specialty) {
            if (str_contains($this->norm($specialty->name), $needle) || str_contains($needle, $this->norm($specialty->name))) {
                return $specialty;
            }
        }

        // Match by the other-language name too (the catalog localises names to the current locale).
        foreach (Specialty::query()->get(['slug', 'name', 'name_bn']) as $row) {
            if ($this->norm((string) $row->name) === $needle || $this->norm((string) $row->name_bn) === $needle) {
                return collect($all)->firstWhere('slug', $row->slug);
            }
        }

        return null;
    }

    /**
     * @return array{type: 'area'|'city', slug: string, name: string, city: string}|null
     */
    public function location(string $text): ?array
    {
        $needle = $this->norm($text);

        if ($needle === '') {
            return null;
        }

        $areas = $this->catalog->areas();

        foreach ($areas as $area) {
            if ($area->slug === $needle || in_array($needle, $this->areaTerms($area), true)) {
                return ['type' => 'area', 'slug' => $area->slug, 'name' => $area->name, 'city' => $area->city];
            }
        }

        foreach ($areas as $area) {
            foreach ($this->cityTerms($area) as $term) {
                if ($term === $needle) {
                    return ['type' => 'city', 'slug' => $area->city_slug, 'name' => $area->city, 'city' => $area->city];
                }
            }
        }

        foreach ($areas as $area) {
            foreach ($this->areaTerms($area) as $term) {
                if (str_contains($term, $needle) || str_contains($needle, $term)) {
                    return ['type' => 'area', 'slug' => $area->slug, 'name' => $area->name, 'city' => $area->city];
                }
            }
        }

        return null;
    }

    /**
     * @return list<array{type: string, slug: string, name: string, city: string, doctors: int}>
     */
    public function searchLocations(string $text, int $limit = 12): array
    {
        $needle = $this->norm($text);
        $matches = [];
        $seenCities = [];

        foreach ($this->catalog->areas() as $area) {
            $cityHit = $needle === '' || collect($this->cityTerms($area))->contains(fn (string $term): bool => str_contains($term, $needle));
            $areaHit = $needle === '' || collect($this->areaTerms($area))->contains(fn (string $term): bool => str_contains($term, $needle));

            if ($cityHit && ! isset($seenCities[$area->city_slug])) {
                $seenCities[$area->city_slug] = true;
                $matches[] = ['type' => 'city', 'slug' => $area->city_slug, 'name' => $area->city, 'city' => $area->city, 'doctors' => collect($this->catalog->areas())->where('city_slug', $area->city_slug)->sum('doctors_count')];
            }

            if ($cityHit || $areaHit) {
                $matches[] = ['type' => 'area', 'slug' => $area->slug, 'name' => $area->name, 'city' => $area->city, 'doctors' => $area->doctors_count];
            }
        }

        return array_slice($matches, 0, $limit);
    }

    /** @return list<string> */
    private function areaTerms(AreaData $area): array
    {
        return array_map($this->norm(...), array_filter([$area->name, ...explode('|', $area->search)]));
    }

    /** @return list<string> */
    private function cityTerms(AreaData $area): array
    {
        return array_map($this->norm(...), array_filter([$area->city, ...explode('|', $area->city_search)]));
    }

    private function norm(string $text): string
    {
        return trim(mb_strtolower(preg_replace('/\s+/u', ' ', $text) ?? $text));
    }
}
