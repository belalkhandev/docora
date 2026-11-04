<?php

declare(strict_types=1);

use App\Modules\Catalog\Database\Seeders\CatalogSeeder;
use App\Modules\Catalog\Services\CatalogService;
use Illuminate\Support\Facades\Cache;

it('survives a serializing cache store round trip', function (): void {
    config(['cache.default' => 'file']);
    Cache::store('file')->flush();
    $this->seed(CatalogSeeder::class);

    $service = app(CatalogService::class);
    $first = $service->specialties();
    $second = $service->specialties();

    expect($second)->toEqual($first)
        ->and($second[0]->slug)->toBeString()
        ->and($service->areas()[0]->city_slug)->toBeString()
        ->and($service->cities())->toHaveCount(3);

    Cache::store('file')->flush();
});
