<?php

declare(strict_types=1);

namespace App\Modules\Appointments\Http\Controllers\Api\V1;

use App\Modules\Appointments\Data\AppointmentFilterData;
use App\Modules\Appointments\Data\AppointmentInputData;
use App\Modules\Appointments\Enums\AppointmentStatus;
use App\Modules\Appointments\Services\AppointmentService;
use App\Modules\Doctors\Support\DoctorScope;
use App\Support\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class DoctorAppointmentController extends ApiController
{
    public function __construct(private readonly AppointmentService $appointments) {}

    public function index(AppointmentFilterData $filters, DoctorScope $scope): JsonResponse
    {
        return $this->paginated($this->appointments->paginate($scope, $filters));
    }

    public function stats(DoctorScope $scope): JsonResponse
    {
        return $this->ok($this->appointments->stats($scope));
    }

    public function show(int $id, DoctorScope $scope): JsonResponse
    {
        return $this->ok($this->appointments->find($scope, $id));
    }

    public function store(AppointmentInputData $data, DoctorScope $scope): JsonResponse
    {
        return $this->created($this->appointments->create($scope, $data));
    }

    public function update(int $id, AppointmentInputData $data, DoctorScope $scope): JsonResponse
    {
        return $this->ok($this->appointments->update($scope, $id, $data));
    }

    public function status(int $id, Request $request, DoctorScope $scope): JsonResponse
    {
        $validated = $request->validate(['status' => ['required', Rule::enum(AppointmentStatus::class)]]);

        return $this->ok($this->appointments->changeStatus($scope, $id, AppointmentStatus::from($validated['status'])));
    }
}
