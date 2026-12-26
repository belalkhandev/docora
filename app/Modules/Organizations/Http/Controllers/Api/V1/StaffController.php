<?php

namespace App\Modules\Organizations\Http\Controllers\Api\V1;

use App\Modules\Organizations\Enums\OrgRole;
use App\Modules\Organizations\Http\Controllers\StaffController as WebStaff;
use App\Modules\Organizations\Services\StaffService;
use App\Modules\Organizations\Support\OrgScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class StaffController extends OrgApiController
{
    public function __construct(private readonly StaffService $staff) {}

    public function index(OrgScope $scope): JsonResponse
    {
        return $this->screen($this->staff->screen($scope));
    }

    public function store(Request $request, OrgScope $scope): JsonResponse
    {
        $data = $request->validate(WebStaff::newRules());

        return $this->created(['id' => $this->staff->add($scope, $data['name'], $data['email'], $data['phone'], OrgRole::from($data['role']), $data['permissions'] ?? null)->id]);
    }

    public function update(int $id, Request $request, OrgScope $scope): JsonResponse
    {
        $data = $request->validate(WebStaff::accessRules());

        return $this->ok(['id' => $this->staff->update($scope, $id, OrgRole::from($data['role']), $data['permissions'] ?? null)->id]);
    }

    public function destroy(int $id, OrgScope $scope): JsonResponse
    {
        $this->staff->remove($scope, $id);

        return $this->ok(['id' => $id]);
    }
}
