<?php

declare(strict_types=1);

namespace App\Modules\Doctors\Services;

use App\Modules\Doctors\Data\DoctorDetailData;
use App\Modules\Doctors\Data\DoctorSearchData;
use App\Modules\Doctors\Data\DoctorSummaryData;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Doctors\Queries\DoctorSearchQuery;
use Illuminate\Pagination\LengthAwarePaginator;

final readonly class DoctorDirectoryService
{
    public function __construct(private DoctorSearchQuery $search) {}

    public function search(DoctorSearchData $filters): LengthAwarePaginator
    {
        return $this->search->paginate($filters)
            ->through(DoctorSummaryData::fromModel(...))
            ->withQueryString();
    }

    public function featured(int $limit = 6, ?string $near = null): array
    {
        $filters = new DoctorSearchData(near: $near, per_page: $limit);

        return $this->search->builder($filters)
            ->with($this->search->relations())
            ->limit($limit)
            ->get()
            ->map(DoctorSummaryData::fromModel(...))
            ->all();
    }

    public function newest(int $limit = 8): array
    {
        return $this->search->builder(new DoctorSearchData(per_page: $limit))
            ->with($this->search->relations())
            ->reorder('doctors.published_at', 'desc')
            ->orderByDesc('doctors.id')
            ->limit($limit)
            ->get()
            ->map(DoctorSummaryData::fromModel(...))
            ->all();
    }

    public function profile(string $slug): DoctorDetailData
    {
        $locale = app()->getLocale();

        $doctor = Doctor::query()
            ->published()
            ->where('slug', $slug)
            ->with([
                'specialties:id,slug,name,name_bn',
                'activeChambers.area.city',
                'activeChambers.hospital:id,slug,name,name_bn',
                ...($locale !== config('docora.base_locale')
                    ? ['translations' => fn ($query) => $query->where('locale', $locale)]
                    : []),
            ])
            ->firstOrFail();

        return DoctorDetailData::fromModel($doctor);
    }
}
