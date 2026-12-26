<?php

namespace App\Modules\Organizations\Http\Controllers\Api\V1;

use App\Modules\Organizations\Enums\LabOrderStatus;
use App\Modules\Organizations\Http\Controllers\LabController as WebLab;
use App\Modules\Organizations\Services\LabOrderService;
use App\Modules\Organizations\Support\OrgScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class LabController extends OrgApiController
{
    public function __construct(private readonly LabOrderService $orders) {}

    public function index(Request $request, OrgScope $scope): JsonResponse
    {
        $filters = $request->validate(WebLab::filterRules());

        return $this->paginated($this->orders->paginate($scope->organizationId(), $filters['search'] ?? null, $filters['status'] ?? null)->through(LabOrderService::row(...)));
    }

    public function status(int $id, Request $request, OrgScope $scope): JsonResponse
    {
        $data = $request->validate(['status' => ['required', Rule::enum(LabOrderStatus::class)]]);
        $this->orders->move($scope, $id, LabOrderStatus::from($data['status']));

        return $this->respond($scope, $id);
    }

    public function upload(int $id, Request $request, OrgScope $scope): JsonResponse
    {
        WebLab::checkFile($request);
        $this->orders->report($scope, $id, $request->file('report'));

        return $this->respond($scope, $id);
    }

    public function report(int $id, OrgScope $scope): StreamedResponse
    {
        return $this->orders->file($this->orders->forOrganization($scope->organizationId(), $id));
    }

    private function respond(OrgScope $scope, int $id): JsonResponse
    {
        return $this->ok(LabOrderService::row($this->orders->forOrganization($scope->organizationId(), $id)));
    }
}
