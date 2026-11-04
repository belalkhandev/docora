<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Services;

use App\Modules\Catalog\Data\AreaData;
use App\Modules\Catalog\Data\CityData;
use App\Modules\Catalog\Data\SpecialtyData;
use App\Modules\Catalog\Models\Area;
use App\Modules\Catalog\Models\City;
use App\Modules\Catalog\Models\Specialty;
use Illuminate\Support\Facades\Cache;

final class CatalogService
{
    private const int TTL = 3600;

    private const array KEYS = ['specialties', 'areas', 'cities'];

    public function specialties(): array
    {
        return $this->remember('specialties', SpecialtyData::class, fn () => Specialty::query()
            ->orderByDesc('doctors_count')->orderBy('name')
            ->get()->map(SpecialtyData::fromModel(...))->all());
    }

    public function areas(): array
    {
        return $this->remember('areas', AreaData::class, fn () => Area::query()
            ->with('city:id,slug,name,name_bn')
            ->orderByDesc('doctors_count')->orderBy('name')
            ->get()->map(AreaData::fromModel(...))->all());
    }

    public function cities(): array
    {
        return $this->remember('cities', CityData::class, fn () => City::query()
            ->orderBy('name')->get()->map(CityData::fromModel(...))->all());
    }

    public function specialtyBySlug(string $slug): ?Specialty
    {
        return Specialty::query()->where('slug', $slug)->first();
    }

    public function cityBySlug(string $slug): ?City
    {
        return City::query()->where('slug', $slug)->first();
    }

    public function areaBySlug(string $citySlug, string $slug): ?Area
    {
        return Area::query()
            ->where('slug', $slug)
            ->whereHas('city', fn ($query) => $query->where('slug', $citySlug))
            ->with('city')
            ->first();
    }

    public function flush(): void
    {
        foreach (self::KEYS as $key) {
            foreach (config('docora.locales') as $locale => $meta) {
                Cache::forget("catalog.{$key}.{$locale}");
            }
        }
    }

    private function remember(string $key, string $data, callable $resolve): array
    {
        $rows = Cache::remember(
            'catalog.'.$key.'.'.app()->getLocale(),
            self::TTL,
            fn (): array => array_map(fn ($item): array => $item->toArray(), $resolve()),
        );

        return array_map(fn (array $row) => $data::from($row), $rows);
    }
}
