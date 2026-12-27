<?php

namespace App\Modules\Appointments\Http\Controllers\Api\V1;

use App\Modules\Appointments\Services\QueueService;
use App\Modules\Chambers\Models\Chamber;
use App\Modules\Doctors\Support\DoctorScope;
use App\Support\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class DoctorQueueController extends ApiController
{
    public function __construct(private readonly QueueService $queue) {}

    public function show(int $chamber, DoctorScope $scope): JsonResponse
    {
        return $this->respond($scope, $chamber);
    }

    public function next(int $chamber, Request $request, DoctorScope $scope): JsonResponse
    {
        $data = $request->validate(['series' => ['nullable', 'in:regular,report']]);

        $this->queue->callNext($scope, $chamber, $data['series'] ?? null);

        return $this->respond($scope, $chamber);
    }

    public function call(int $chamber, int $appointment, DoctorScope $scope): JsonResponse
    {
        $this->queue->call($scope, $chamber, $appointment);

        return $this->respond($scope, $chamber);
    }

    public function recall(int $chamber, DoctorScope $scope): JsonResponse
    {
        $this->queue->recall($scope, $chamber);

        return $this->respond($scope, $chamber);
    }

    /** The calls a phone made without internet, sent when it is back. */
    public function calls(Request $request, DoctorScope $scope): JsonResponse
    {
        $data = $request->validate([
            'calls' => ['required', 'array', 'max:100'],
            'calls.*.appointment' => ['required', 'integer'],
            'calls.*.called_at' => ['required', 'date'],
        ]);

        return $this->ok(['saved' => $this->queue->takeCalls($scope, $data['calls'])]);
    }

    private function respond(DoctorScope $scope, int $chamberId): JsonResponse
    {
        $chamber = collect($this->queue->chambers($scope))->first(fn (Chamber $item): bool => $item->id === $chamberId);

        abort_if($chamber === null, 404);

        $date = now()->toDateString();

        return $this->ok([
            'date' => $date,
            'state' => $this->queue->state($chamber, $date),
            'appointments' => $this->queue->roster($chamber, $date),
        ]);
    }
}
