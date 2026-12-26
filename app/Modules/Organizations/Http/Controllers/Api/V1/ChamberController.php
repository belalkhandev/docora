<?php

namespace App\Modules\Organizations\Http\Controllers\Api\V1;

use App\Modules\Catalog\Services\CatalogService;
use App\Modules\Chambers\Data\ChamberInputData;
use App\Modules\Organizations\Services\OrgChamberDesk;
use App\Modules\Organizations\Support\OrgScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class ChamberController extends OrgApiController
{
    public function __construct(private readonly OrgChamberDesk $desk, private readonly CatalogService $catalog) {}

    public function index(int $membershipId, OrgScope $scope): JsonResponse
    {
        $membership = $this->desk->membership($scope, $membershipId);

        return $this->ok(['doctor_name' => $membership->doctor->fullName(), 'chambers' => $this->desk->of($membership), 'areas' => $this->catalog->areas()]);
    }

    public function store(int $membershipId, ChamberInputData $data, OrgScope $scope): JsonResponse
    {
        $this->desk->add($scope, $membershipId, $data);

        return $this->index($membershipId, $scope);
    }

    public function update(int $membershipId, int $id, ChamberInputData $data, OrgScope $scope): JsonResponse
    {
        $this->desk->update($scope, $membershipId, $id, $data);

        return $this->index($membershipId, $scope);
    }

    public function active(int $membershipId, int $id, Request $request, OrgScope $scope): JsonResponse
    {
        $this->desk->setActive($scope, $membershipId, $id, (bool) $request->validate(['active' => ['required', 'boolean']])['active']);

        return $this->index($membershipId, $scope);
    }
}
