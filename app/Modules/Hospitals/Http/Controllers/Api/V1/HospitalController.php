<?php

declare(strict_types=1);

namespace App\Modules\Hospitals\Http\Controllers\Api\V1;

use App\Modules\Hospitals\Services\HospitalService;
use App\Support\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class HospitalController extends ApiController
{
    public function __construct(private readonly HospitalService $hospitals) {}

    public function index(Request $request): JsonResponse
    {
        return $this->paginated($this->hospitals->paginate(
            $request->query('city'),
            min(50, max(1, (int) $request->query('per_page', 12))),
            max(1, (int) $request->query('page', 1)),
        ));
    }

    public function show(string $hospital): JsonResponse
    {
        return $this->ok($this->hospitals->find($hospital));
    }
}
