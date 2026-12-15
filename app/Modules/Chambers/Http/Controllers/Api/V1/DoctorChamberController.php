<?php

declare(strict_types=1);

namespace App\Modules\Chambers\Http\Controllers\Api\V1;

use App\Modules\Chambers\Data\ChamberInputData;
use App\Modules\Chambers\Services\ChamberService;
use App\Modules\Doctors\Support\DoctorScope;
use App\Support\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class DoctorChamberController extends ApiController
{
    public function __construct(private readonly ChamberService $chambers) {}

    public function index(DoctorScope $scope): JsonResponse
    {
        return $this->ok($this->chambers->list($scope->doctorId));
    }

    public function show(int $id, DoctorScope $scope): JsonResponse
    {
        return $this->ok($this->chambers->find($scope->doctorId, $id));
    }

    public function store(ChamberInputData $data, DoctorScope $scope): JsonResponse
    {
        return $this->created($this->chambers->create($scope->doctorId, $data));
    }

    public function update(int $id, ChamberInputData $data, DoctorScope $scope): JsonResponse
    {
        return $this->ok($this->chambers->update($scope->doctorId, $id, $data));
    }

    public function active(int $id, Request $request, DoctorScope $scope): JsonResponse
    {
        $active = $request->validate(['active' => ['required', 'boolean']])['active'];

        return $this->ok($this->chambers->setActive($scope->doctorId, $id, (bool) $active));
    }

    public function destroy(int $id, DoctorScope $scope): Response
    {
        $this->chambers->delete($scope->doctorId, $id);

        return $this->noContent();
    }
}
