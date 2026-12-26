<?php

namespace App\Modules\Organizations\Http\Controllers\Api\V1;

use App\Modules\Organizations\Data\PatientBillInputData;
use App\Modules\Organizations\Enums\PatientPaymentMethod;
use App\Modules\Organizations\Http\Controllers\PatientBillController as WebBills;
use App\Modules\Organizations\Services\PatientBillScreens;
use App\Modules\Organizations\Services\PatientBillService;
use App\Modules\Organizations\Support\OrgScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class PatientBillController extends OrgApiController
{
    public function __construct(private readonly PatientBillService $bills, private readonly PatientBillScreens $screens) {}

    public function index(Request $request, OrgScope $scope): JsonResponse
    {
        return $this->paginated($this->bills->paginate($scope->organizationId(), $request->validate(WebBills::FILTER_RULES))->through(PatientBillScreens::row(...)));
    }

    public function draft(Request $request, OrgScope $scope): JsonResponse
    {
        $id = $request->validate(['appointment' => ['nullable', 'integer']])['appointment'] ?? null;

        return $this->screen($this->screens->draft($scope, $id === null ? null : (int) $id));
    }

    public function store(PatientBillInputData $data, OrgScope $scope): JsonResponse
    {
        return $this->created(['id' => $this->bills->create($scope, $data)->id]);
    }

    public function show(int $id, OrgScope $scope): JsonResponse
    {
        return $this->screen([...$this->screens->show($scope, $id), 'letterhead' => $scope->organization->receiptHead()]);
    }

    public function pay(int $id, Request $request, OrgScope $scope): JsonResponse
    {
        $data = $request->validate([...WebBills::moneyRules(), 'reference' => ['nullable', 'string', 'max:60']]);
        $this->bills->pay($scope, $id, $data['request_key'], (float) $data['amount'], PatientPaymentMethod::from($data['method']), $data['reference'] ?? null);

        return $this->show($id, $scope);
    }

    public function refund(int $id, Request $request, OrgScope $scope): JsonResponse
    {
        $data = $request->validate([...WebBills::moneyRules(), ...WebBills::REASON_RULES]);
        $this->bills->refund($scope, $id, $data['request_key'], (float) $data['amount'], PatientPaymentMethod::from($data['method']), $data['reason']);

        return $this->show($id, $scope);
    }

    public function discount(int $id, Request $request, OrgScope $scope): JsonResponse
    {
        $data = $request->validate(['amount' => WebBills::moneyRules()['amount'], ...WebBills::REASON_RULES]);
        $this->bills->discount($scope, $id, (float) $data['amount'], $data['reason']);

        return $this->show($id, $scope);
    }

    public function cancel(int $id, Request $request, OrgScope $scope): JsonResponse
    {
        $this->bills->cancel($scope, $id, $request->validate(WebBills::REASON_RULES)['reason']);

        return $this->show($id, $scope);
    }

    public function closing(Request $request, OrgScope $scope): JsonResponse
    {
        return $this->screen($this->screens->closing($scope, $request->validate(WebBills::CLOSING_RULES)['date'] ?? null));
    }
}
