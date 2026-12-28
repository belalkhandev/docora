<?php

namespace App\Modules\Hospitals\Services;

use App\Modules\Hospitals\Data\HospitalData;
use App\Modules\Hospitals\Models\Hospital;
use App\Support\RichText;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

final class HospitalService
{
    private function withDoctorCount(): Builder
    {
        return Hospital::query()->addSelect(['hospitals.*', 'doctors_count' => DB::table('chambers')
            ->join('doctors', 'doctors.id', '=', 'chambers.doctor_id')
            ->selectRaw('COUNT(DISTINCT chambers.doctor_id)')
            ->whereColumn('chambers.hospital_id', 'hospitals.id')
            ->where('chambers.is_active', true)
            ->where('doctors.status', 'published')
            ->where('doctors.is_listed', true)]);
    }

    public function all(): array
    {
        return $this->withDoctorCount()->with(self::RELATIONS)->orderByDesc('featured')->orderByDesc('doctors_count')->orderBy('name')->get()->map(HospitalData::fromModel(...))->all();
    }

    private const array RELATIONS = ['city:id,slug,name,name_bn', 'area:id,slug,name,name_bn'];

    /** @return list<HospitalData> */
    public function withDepartment(string $department): array
    {
        return $this->withDoctorCount()
            ->with(self::RELATIONS)
            ->whereJsonContains('departments', $department)
            ->orderByDesc('featured')->orderByDesc('doctors_count')->orderBy('name')
            ->get()->map(HospitalData::fromModel(...))->all();
    }

    public function paginate(?string $city = null, int $perPage = 12, int $page = 1): LengthAwarePaginator
    {
        return Hospital::query()
            ->with(self::RELATIONS)
            ->when($city, fn ($query) => $query->whereIn('city_id', fn ($sub) => $sub->select('id')->from('cities')->where('slug', $city)))
            ->orderByDesc('featured')->orderBy('name')
            ->paginate($perPage, page: $page)
            ->through(HospitalData::fromModel(...));
    }

    public function options(): array
    {
        return DB::table('hospitals')
            ->join('areas', 'areas.id', '=', 'hospitals.area_id')
            ->join('cities', 'cities.id', '=', 'hospitals.city_id')
            ->orderBy('hospitals.name')
            ->get(['hospitals.slug', 'hospitals.name', 'hospitals.address', 'hospitals.phone', 'areas.name as area', 'cities.name as city'])
            ->map(fn (object $row): array => (array) $row)
            ->all();
    }

    public function featured(int $limit = 3): array
    {
        return Hospital::query()
            ->with(self::RELATIONS)
            ->where('featured', true)
            ->orderBy('name')->limit($limit)->get()
            ->map(HospitalData::fromModel(...))->all();
    }

    public function find(string $slug): HospitalData
    {
        $hospital = $this->withDoctorCount()->with(self::RELATIONS)->where('slug', $slug)->firstOrFail();
        $data = HospitalData::fromModel($hospital);
        $data->about_html = RichText::html($hospital->localizedAbout());

        return $data;
    }
}
