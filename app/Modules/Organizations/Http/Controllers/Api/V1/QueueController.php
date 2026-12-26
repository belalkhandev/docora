<?php

namespace App\Modules\Organizations\Http\Controllers\Api\V1;

use App\Modules\Appointments\Services\QueueService;
use App\Modules\Organizations\Services\ManagedChambers;
use App\Modules\Organizations\Support\OrgScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The live queue of one chamber, in the same shape as the doctor's own. */
final class QueueController extends OrgApiController
{
    public function __construct(private readonly QueueService $queue, private readonly ManagedChambers $chambers) {}

    public function show(int $chamber, OrgScope $scope): JsonResponse
    {
        return $this->respond($scope, $chamber);
    }

    public function next(int $chamber, Request $request, OrgScope $scope): JsonResponse
    {
        $data = $request->validate(['series' => ['nullable', 'in:regular,report']]);
        $this->queue->callNext($this->chambers->scopeForChamber($scope, $chamber), $chamber, $data['series'] ?? null);

        return $this->respond($scope, $chamber);
    }

    public function call(int $chamber, int $appointment, OrgScope $scope): JsonResponse
    {
        $this->queue->call($this->chambers->scopeForChamber($scope, $chamber), $chamber, $appointment);

        return $this->respond($scope, $chamber);
    }

    public function recall(int $chamber, OrgScope $scope): JsonResponse
    {
        $this->queue->recall($this->chambers->scopeForChamber($scope, $chamber), $chamber);

        return $this->respond($scope, $chamber);
    }

    private function respond(OrgScope $scope, int $chamberId): JsonResponse
    {
        $chamber = $this->chambers->forOrganization($scope)->find($chamberId);
        abort_if($chamber === null, 404);
        $date = now()->toDateString();

        return $this->ok(['date' => $date, 'state' => $this->queue->state($chamber, $date), 'appointments' => $this->queue->roster($chamber, $date)]);
    }
}
