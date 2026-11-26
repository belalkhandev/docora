<?php

declare(strict_types=1);

namespace App\Modules\Desktop\Services;

use App\Modules\Organizations\Services\OrganizationDirectory;
use Illuminate\Support\Facades\DB;

final readonly class BootstrapService
{
    public const array DATASETS = ['drugs', 'drug_generics', 'complaints', 'diagnoses', 'investigations', 'advices', 'examinations', 'frequencies', 'instructions'];

    private const array OWNED = ['drugs', 'complaints', 'diagnoses', 'investigations', 'advices', 'examinations', 'frequencies', 'instructions'];

    public function __construct(private OrganizationDirectory $organizations) {}

    public function page(string $dataset, int $after, int $limit, int $doctorId): array
    {
        $rows = DB::table($dataset)
            ->when($dataset === 'drugs', fn ($query) => $this->drugs($query, $doctorId))
            ->when($dataset !== 'drugs' && in_array($dataset, self::OWNED, true), fn ($query) => $query->where(fn ($inner) => $inner->whereNull('doctor_id')->orWhere('doctor_id', $doctorId)))
            ->where('id', '>', $after)->orderBy('id')->limit($limit)->get();

        return [
            'rows' => $rows->all(),
            'next_after' => $rows->count() === $limit ? (int) $rows->last()->id : null,
        ];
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
