<?php

namespace App\Modules\Doctors\Queries;

use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Data\DoctorSearchData;
use App\Modules\Doctors\Models\Doctor;
use App\Support\RankedSearch;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

final class DoctorSearchQuery
{
    private const float KM_PER_DEGREE = 111.0;

    public function paginate(DoctorSearchData $filters): LengthAwarePaginator
    {
        return $this->builder($filters)
            ->with($this->relations())
            ->paginate($filters->per_page, page: $filters->page);
    }

    /** @return Builder<Doctor> */
    public function builder(DoctorSearchData $filters): Builder
    {
        $query = Doctor::query()->published()->select(array_map(
            fn (string $column): string => "doctors.{$column}",
            Doctor::LISTING_COLUMNS,
        ));

        $this->filter($query, $filters);

        $coordinates = $filters->coordinates();

        if ($coordinates !== null) {
            $query->addSelect(['distance_km' => $this->distanceSubquery($coordinates)]);
        }

        $this->sort($query, $filters, $coordinates !== null);

        return $query;
    }

    public function relations(): array
    {
        $relations = [
            'specialties:id,slug,name,name_bn',
            'activeChambers:id,doctor_id,area_id,position,phone,schedule,is_active',
            'activeChambers.area:id,city_id,slug,name,name_bn',
            'activeChambers.area.city:id,slug,name,name_bn',
        ];

        if (app()->getLocale() !== config('docora.base_locale')) {
            $relations['translations'] = fn ($query) => $query
                ->select(['id', 'doctor_id', 'locale', 'full_name', 'headline'])
                ->where('locale', app()->getLocale());
        }

        return $relations;
    }

    private function filter(Builder $query, DoctorSearchData $filters): void
    {
        if ($filters->q !== null) {
            $this->search($query, $filters->q);
        }

        if ($filters->specialty !== null) {
            $query->whereIn('doctors.id', fn (QueryBuilder $sub) => $sub
                ->select('doctor_specialty.doctor_id')->from('doctor_specialty')
                ->join('specialties', 'specialties.id', '=', 'doctor_specialty.specialty_id')
                ->where('specialties.slug', $filters->specialty));
        }

        if ($filters->area !== null || $filters->city !== null || $filters->hospital !== null) {
            $query->whereExists(fn (QueryBuilder $sub) => $this->chamberFilter($sub, $filters));
        }

        $coordinates = $filters->coordinates();

        if ($coordinates !== null && $filters->radius_km !== null) {
            $query->whereExists(fn (QueryBuilder $sub) => $this->withinRadius($sub, $coordinates, $filters->radius_km));
        }
    }

    private function chamberFilter(QueryBuilder $sub, DoctorSearchData $filters): void
    {
        $sub->selectRaw('1')->from('chambers')->whereColumn('chambers.doctor_id', 'doctors.id')->where('chambers.is_active', true);

        if ($filters->area !== null || $filters->city !== null) {
            $sub->whereIn('chambers.area_id', function (QueryBuilder $areas) use ($filters): void {
                $areas->select('areas.id')->from('areas');

                if ($filters->area !== null) {
                    $areas->where('areas.slug', $filters->area);
                }

                if ($filters->city !== null) {
                    $areas->whereIn('areas.city_id', fn (QueryBuilder $cities) => $cities
                        ->select('id')->from('cities')->where('slug', $filters->city));
                }
            });
        }

        if ($filters->hospital !== null) {
            $sub->whereIn('chambers.hospital_id', fn (QueryBuilder $hospitals) => $hospitals
                ->select('id')->from('hospitals')->where('slug', $filters->hospital));
        }
    }

    private function withinRadius(QueryBuilder $sub, array $coordinates, float $radius): void
    {
        $latDelta = $radius / self::KM_PER_DEGREE;
        $lngDelta = $radius / (self::KM_PER_DEGREE * max(cos(deg2rad($coordinates['lat'])), 0.01));

        $sub->selectRaw('1')->from('chambers')
            ->whereColumn('chambers.doctor_id', 'doctors.id')
            ->where('chambers.is_active', true)
            ->whereBetween('chambers.latitude', [$coordinates['lat'] - $latDelta, $coordinates['lat'] + $latDelta])
            ->whereBetween('chambers.longitude', [$coordinates['lng'] - $lngDelta, $coordinates['lng'] + $lngDelta]);
    }

    private function search(Builder $query, string $term): void
    {
        $words = preg_split('/\s+/u', trim($term), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $clean = array_filter(array_map(
            fn (string $word): string => preg_replace('/[^\p{L}\p{M}\p{N}]/u', '', $word) ?? '',
            $words,
        ), fn (string $word): bool => $word !== '');

        foreach ($clean as $word) {
            $query->where('doctors.search_text', 'like', '%'.$word.'%');
        }
    }

    private function bestMatchFirst(Builder $query, string $term): void
    {
        (new RankedSearch($term, fn (Builder $inner, string $pattern) => $inner
            ->where(DB::raw("CONCAT_WS(' ', doctors.first_name, doctors.last_name)"), 'like', $pattern)
            ->orWhereHas('translations', fn (Builder $translations) => $translations->where('full_name', 'like', $pattern))
            ->orWhereHas('specialties', fn (Builder $specialties) => $specialties->whereAny(['name', 'name_bn'], 'like', $pattern))))->order($query);
    }

    private function distanceSubquery(array $coordinates): Builder
    {
        return Chamber::query()
            ->selectRaw(
                'MIN(6371 * ACOS(LEAST(1, COS(RADIANS(?)) * COS(RADIANS(latitude)) * COS(RADIANS(longitude) - RADIANS(?)) + SIN(RADIANS(?)) * SIN(RADIANS(latitude)))))',
                [$coordinates['lat'], $coordinates['lng'], $coordinates['lat']],
            )
            ->whereColumn('chambers.doctor_id', 'doctors.id')
            ->where('is_active', true)
            ->whereNotNull('latitude');
    }

    private function sort(Builder $query, DoctorSearchData $filters, bool $hasLocation): void
    {
        if ($filters->q !== null && $filters->sort === null) {
            $this->bestMatchFirst($query, $filters->q);
        }

        $sort = $filters->sort ?? ($hasLocation ? 'distance' : 'rating');
        $claimedFirst = '(doctors.imported_at IS NOT NULL AND doctors.claimed_at IS NULL)';

        if (in_array($sort, ['experience', 'fee'], true)) {
            $query->orderByRaw($claimedFirst);
        }

        match ($sort) {
            'distance' => $hasLocation
                ? $query->orderByRaw('distance_km IS NULL')->orderBy('distance_km')
                : $query->orderByDesc('doctors.rating'),
            'experience' => $query->orderByDesc('doctors.years_of_experience'),
            'fee' => $query->orderByRaw('doctors.min_fee IS NULL')->orderBy('doctors.min_fee'),
            default => $query->orderByDesc('doctors.rating'),
        };

        $query->orderByDesc('doctors.reviews_count')->orderByRaw($claimedFirst)->orderBy('doctors.id');
    }
}
