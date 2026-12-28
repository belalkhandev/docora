<?php

namespace App\Modules\Catalog\Actions;

use App\Modules\Catalog\Services\CatalogService;
use Illuminate\Support\Facades\DB;

final readonly class RefreshCatalogCountsAction
{
    public function __construct(private CatalogService $catalog) {}

    public function handle(): void
    {
        DB::update(
            "UPDATE specialties SET doctors_count = (SELECT COUNT(*) FROM doctor_specialty JOIN doctors ON doctors.id = doctor_specialty.doctor_id WHERE doctor_specialty.specialty_id = specialties.id AND doctors.status = 'published' AND doctors.is_listed = 1)"
        );

        DB::update(
            "UPDATE areas SET doctors_count = (SELECT COUNT(DISTINCT chambers.doctor_id) FROM chambers INNER JOIN doctors ON doctors.id = chambers.doctor_id WHERE chambers.area_id = areas.id AND chambers.is_active = 1 AND doctors.status = 'published' AND doctors.is_listed = 1)"
        );

        $this->catalog->flush();
    }
}
