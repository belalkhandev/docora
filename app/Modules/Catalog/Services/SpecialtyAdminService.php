<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Services;

use App\Modules\Catalog\Models\Specialty;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Seo\Services\SitemapCache;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final readonly class SpecialtyAdminService
{
    public function __construct(
        private CatalogService $catalog,
        private SitemapCache $sitemap,
    ) {}

    public function all(): array
    {
        return Specialty::query()->orderBy('name')->get()->all();
    }

    public function save(?int $id, string $name, ?string $nameBn): Specialty
    {
        $specialty = $id ? Specialty::query()->findOrFail($id) : new Specialty;

        $specialty->fill([
            'name' => $name,
            'name_bn' => $nameBn,
            'slug' => $specialty->slug ?? $this->uniqueSlug($name),
        ])->save();

        $this->flush();

        return $specialty;
    }

    public function delete(int $id): void
    {
        $specialty = Specialty::query()->findOrFail($id);

        if (Doctor::query()->whereHas('specialties', fn ($query) => $query->whereKey($id))->exists()) {
            throw ValidationException::withMessages(['specialty' => 'This specialty is used by doctors and cannot be deleted.']);
        }

        $specialty->delete();
        $this->flush();
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'specialty';
        $slug = $base;

        for ($counter = 2; Specialty::query()->where('slug', $slug)->exists(); $counter++) {
            $slug = "{$base}-{$counter}";
        }

        return $slug;
    }

    private function flush(): void
    {
        $this->catalog->flush();
        $this->sitemap->flush();
    }
}
