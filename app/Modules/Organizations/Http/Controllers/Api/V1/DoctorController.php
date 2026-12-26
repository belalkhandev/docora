<?php

namespace App\Modules\Organizations\Http\Controllers\Api\V1;

use App\Modules\Organizations\Data\NewDoctorData;
use App\Modules\Organizations\Http\Controllers\DoctorController as WebDoctors;
use App\Modules\Organizations\Services\InvitationService;
use App\Modules\Organizations\Services\OrgBillingService;
use App\Modules\Organizations\Services\OrgDoctorScreens;
use App\Modules\Organizations\Services\OrgDoctorService;
use App\Modules\Organizations\Support\OrgScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class DoctorController extends OrgApiController
{
    public function __construct(
        private readonly OrgDoctorScreens $screens,
        private readonly OrgDoctorService $doctors,
        private readonly InvitationService $invitations,
        private readonly OrgBillingService $seats,
    ) {}

    public function index(OrgScope $scope): JsonResponse
    {
        return $this->screen($this->screens->index($scope));
    }

    public function store(NewDoctorData $data, OrgScope $scope): JsonResponse
    {
        return $this->created(['id' => $this->doctors->add($scope, $data)->id]);
    }

    public function invite(Request $request, OrgScope $scope): JsonResponse
    {
        $data = $request->validate(WebDoctors::INVITE_RULES);

        return $this->created(['id' => $this->invitations->invite($scope, $data['by'], $data['value'])->id]);
    }

    public function resend(int $id, OrgScope $scope): JsonResponse
    {
        $this->invitations->resend($scope, $id);

        return $this->index($scope);
    }

    public function cancel(int $id, OrgScope $scope): JsonResponse
    {
        $this->invitations->cancel($scope, $id);

        return $this->index($scope);
    }

    public function seat(int $id, Request $request, OrgScope $scope): JsonResponse
    {
        $data = $request->validate(['subscription_id' => ['nullable', 'integer']]);
        $this->seats->assign($scope, $id, isset($data['subscription_id']) ? (int) $data['subscription_id'] : null);

        return $this->index($scope);
    }
}
