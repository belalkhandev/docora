<?php

declare(strict_types=1);

namespace App\Modules\Appointments\Http\Controllers\Api\V1;

use App\Modules\Appointments\Data\AppointmentInputData;
use App\Modules\Appointments\Services\AppointmentService;
use App\Support\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class BookingController extends ApiController
{
    public function __construct(private readonly AppointmentService $appointments) {}

    public function availability(int $chamber): JsonResponse
    {
        return $this->ok($this->appointments->availability($chamber));
    }

    public function store(AppointmentInputData $data, Request $request): JsonResponse
    {
        return $this->created($this->appointments->book($data, $request->user('sanctum'), 'api'));
    }
}
