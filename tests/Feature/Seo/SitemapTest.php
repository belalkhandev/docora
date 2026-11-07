<?php

declare(strict_types=1);

use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Catalog\Models\Area;
use App\Modules\Catalog\Models\Specialty;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Models\Doctor;
use Illuminate\Support\Facades\Cache;

it('builds a sitemap index and per-source sitemaps with hreflang alternates', function (): void {
    Cache::flush();
    $this->seed(CatalogSeeder::class);

    $doctor = Doctor::factory()->create(['slug' => 'dr-sitemap', 'specialty_id' => Specialty::query()->value('id')]);
    Chamber::factory()->create(['doctor_id' => $doctor->id, 'area_id' => Area::query()->value('id')]);

    $this->get('/sitemap.xml')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
        ->assertSee(route('sitemap.show', 'doctors'), false)
        ->assertSee(route('sitemap.show', 'pages'), false);

    $this->get('/sitemap-doctors.xml')
        ->assertOk()
        ->assertSee('<loc>'.url('/doctors/dr-sitemap').'</loc>', false)
        ->assertSee('<loc>'.url('/en/doctors/dr-sitemap').'</loc>', false)
        ->assertSee('hreflang="x-default"', false);

    $this->get('/sitemap-pages.xml')->assertOk()->assertSee('<loc>'.url('/doctors').'</loc>', false);
    $this->get('/sitemap-unknown.xml')->assertNotFound();
});
