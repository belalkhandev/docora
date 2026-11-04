<?php

declare(strict_types=1);

namespace App\Modules\Doctors\Http\Controllers\Api\V1;

use App\Modules\Doctors\Data\DoctorSearchData;
use App\Modules\Doctors\Services\DoctorDirectoryService;
use App\Support\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;

final class DoctorController extends ApiController
{
    public function __construct(private readonly DoctorDirectoryService $directory) {}

    public function index(DoctorSearchData $filters): JsonResponse
    {
        return $this->paginated($this->directory->search($filters));
    }

    public function show(string $doctor): JsonResponse
    {
        return $this->ok($this->directory->profile($doctor));
    }
}
