<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Api\V1;

use App\Modules\Catalog\Services\CatalogService;
use App\Support\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;

final class CatalogController extends ApiController
{
    public function __construct(private readonly CatalogService $catalog) {}

    public function specialties(): JsonResponse
    {
        return $this->ok($this->catalog->specialties());
    }

    public function areas(): JsonResponse
    {
        return $this->ok($this->catalog->areas());
    }

    public function cities(): JsonResponse
    {
        return $this->ok($this->catalog->cities());
    }
}
