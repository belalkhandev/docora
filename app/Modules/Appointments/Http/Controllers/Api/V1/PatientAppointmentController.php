<?php

declare(strict_types=1);

namespace App\Modules\Appointments\Http\Controllers\Api\V1;

use App\Modules\Appointments\Services\AppointmentService;
use App\Support\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class PatientAppointmentController extends ApiController
{
    public function __construct(private readonly AppointmentService $appointments) {}

    public function index(Request $request): JsonResponse
    {
        return $this->paginated($this->appointments->forPatient($request->user(), max(1, (int) $request->query('page', 1))));
    }

    public function cancel(Request $request, string $reference): JsonResponse
    {
        return $this->ok($this->appointments->cancelForPatient($request->user(), $reference));
    }
}
