<?php

namespace App\Modules\Desktop\Services;

use App\Modules\Desktop\Enums\SyncType;
use App\Modules\Desktop\Models\Device;
use App\Modules\Organizations\Services\OrganizationDirectory;
use App\Modules\Prescriptions\Models\Drug;
use App\Modules\Prescriptions\Support\DrugKey;
use Illuminate\Support\Facades\DB;

final readonly class BootstrapService
{
    public const array DATASETS = ['drugs', 'drug_generics', 'complaints', 'diagnoses', 'investigations', 'advices', 'examinations', 'frequencies', 'instructions', 'observations', 'exam_findings', 'allergies', 'surgeries', 'lifestyles', 'units'];

    public function __construct(private OrganizationDirectory $organizations) {}

    public function page(string $dataset, int $after, int $limit, Device $device): array
    {
        $doctorId = $device->doctor_id;
        $withKey = $dataset === 'drugs' && $device->protocol >= SyncType::OFFLINE_PROTOCOL;
        $rows = DB::table($dataset)
            ->when($dataset === 'drugs', fn ($query) => $this->drugs($query, $doctorId))
            ->when(! in_array($dataset, ['drugs', 'drug_generics'], true), fn ($query) => $this->terms($query, $doctorId))
            ->where('id', '>', $after)->orderBy('id')->limit($limit)->get();

        $hidden = ['added_by_doctor_id' => true, 'added_by_organization_id' => true, ...($dataset === 'drugs' ? [] : ['organization_id' => true])];

        return [
            'rows' => $rows->map(fn (object $row): array => [...array_diff_key((array) $row, $hidden), ...($withKey ? ['match_key' => DrugKey::for((new Drug)->forceFill((array) $row))] : [])])->all(),
            'next_after' => $rows->count() === $limit ? (int) $rows->last()->id : null,
        ];
    }

    private function terms($query, int $doctorId)
    {
        $organizationIds = $this->organizations->termOrgIdsFor($doctorId);

        return $query->where(fn ($inner) => $inner
            ->where(fn ($global) => $global->whereNull('doctor_id')->whereNull('organization_id'))
            ->orWhere('doctor_id', $doctorId)
            ->when($organizationIds !== [], fn ($orgs) => $orgs->orWhereIn('organization_id', $organizationIds)));
    }

    /** Global and own rows as before, plus the active medicines of organizations whose catalog the doctor has on. */
    private function drugs($query, int $doctorId)
    {
        $organizationIds = $this->organizations->catalogOrgIdsFor($doctorId);

        return $query->where(fn ($inner) => $inner
            ->where(fn ($global) => $global->whereNull('doctor_id')->whereNull('organization_id'))
            ->orWhere('doctor_id', $doctorId)
            ->when($organizationIds !== [], fn ($orgs) => $orgs->orWhere(fn ($own) => $own->whereIn('organization_id', $organizationIds)->where('is_active', true))));
    }
}
