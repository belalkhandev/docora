<?php

declare(strict_types=1);

namespace App\Modules\Hospitals\Services;

use App\Modules\Catalog\Models\Area;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Hospitals\Data\HospitalInputData;
use App\Modules\Hospitals\Models\Hospital;
use App\Modules\Seo\Services\SitemapCache;
use App\Support\RichText;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

final readonly class HospitalAdminService
{
    public function __construct(private SitemapCache $sitemap) {}

    public function paginate(?string $search, int $page, int $perPage = 20): LengthAwarePaginator
    {
        return Hospital::query()
            ->with(['city:id,name', 'area:id,name'])
            ->when($search, fn ($query, string $term) => $query->where('name', 'like', "%{$term}%"))
            ->orderBy('name')
            ->paginate($perPage, ['id', 'slug', 'name', 'ownership', 'featured', 'city_id', 'area_id', 'beds'], 'page', $page);
    }

    public function save(?int $id, HospitalInputData $data): Hospital
    {
        $area = Area::query()
            ->where('slug', $data->area)
            ->when($data->city, fn ($query, string $city) => $query->whereHas('city', fn ($cities) => $cities->where('slug', $city)))
            ->firstOrFail();

        $hospital = $id ? Hospital::query()->findOrFail($id) : new Hospital;

        $hospital->fill([
            'slug' => $hospital->slug ?? $this->uniqueSlug($data->name),
            'city_id' => $area->city_id,
            'area_id' => $area->id,
            'name' => $data->name,
            'name_bn' => $data->name_bn,
            'ownership' => $data->ownership,
            'featured' => $data->featured,
            'address' => $data->address,
            'phone' => $data->phone,
            'emergency_phone' => $data->emergency_phone,
            'website' => $data->website,
            'established' => $data->established,
            'beds' => $data->beds,
            'about' => RichText::html($data->about) ?? '',
            'about_bn' => RichText::html($data->about_bn),
            'departments' => $data->departmentList(),
        ])->save();

        $this->sitemap->flush();

        return $hospital;
    }

    public function delete(int $id): void
    {
        $hospital = Hospital::query()->findOrFail($id);

        Chamber::query()->where('hospital_id', $id)->update(['hospital_id' => null]);
        $hospital->delete();

        $this->sitemap->flush();
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'hospital';
        $slug = $base;

        for ($counter = 2; Hospital::query()->where('slug', $slug)->exists(); $counter++) {
            $slug = "{$base}-{$counter}";
        }

        return $slug;
    }
}
