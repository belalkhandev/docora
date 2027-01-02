<?php

namespace App\Modules\Organizations\Http\Controllers;

use App\Modules\Organizations\Enums\LabReportStep;
use App\Modules\Organizations\Enums\LabResultFlag;
use App\Modules\Organizations\Services\LabOrderService;
use App\Modules\Organizations\Services\LabReportService;
use App\Modules\Organizations\Services\LabReportSheet;
use App\Modules\Organizations\Support\OrgScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class LabReportController extends Controller
{
    public function __construct(private readonly LabReportService $reports, private readonly LabOrderService $orders, private readonly LabReportSheet $sheet) {}

    public function bill(int $id, OrgScope $scope): Response
    {
        return Inertia::render('Org/Lab/Order', $this->orders->billScreen($scope, $id));
    }

    public function collect(int $id, OrgScope $scope): RedirectResponse
    {
        $this->orders->collectAll($scope, $id);

        return back();
    }

    public function printBill(int $id, OrgScope $scope): HttpResponse
    {
        $orders = $this->orders->releasedOnBill($scope->organizationId(), $id);
        abort_if($orders->isEmpty(), 404);

        return $this->sheet->response($scope->organization, $orders->toBase(), true);
    }

    public function edit(int $id, OrgScope $scope): Response
    {
        return Inertia::render('Org/Lab/Results', $this->reports->screen($scope, $id));
    }

    public function print(int $id, OrgScope $scope): HttpResponse
    {
        $order = $this->orders->forOrganization($scope->organizationId(), $id);
        abort_if($order->report === null, 404);

        return $this->sheet->response($scope->organization, collect([$order]), true);
    }

    public function save(int $id, Request $request, OrgScope $scope): RedirectResponse
    {
        $data = $request->validate([
            'step' => ['required', Rule::enum(LabReportStep::class)],
            'version' => ['required', 'integer', 'min:0'],
            'sample' => ['nullable', 'string', 'max:60'],
            'results' => ['array', 'max:200'],
            'results.*.parameter_id' => ['required', 'integer', 'distinct'],
            'results.*.value' => ['nullable', 'string', 'max:500'],
            'results.*.reference' => ['nullable', 'string', 'max:160'],
            'results.*.flag' => ['nullable', Rule::in([LabReportService::AUTO, ...array_column(LabResultFlag::cases(), 'value')])],
            'results.*.note' => ['nullable', 'string', 'max:200'],
            'findings' => ['nullable', 'string', 'max:10000'],
            'impression' => ['nullable', 'string', 'max:3000'],
            'note' => ['nullable', 'string', 'max:2000'],
            'signatory_ids' => ['array', 'max:4'],
            'signatory_ids.*' => ['integer'],
        ], attributes: ['results.*.value' => 'result', 'results.*.reference' => 'normal range', 'results.*.note' => 'note']);

        $this->reports->save($scope, $id, $data, LabReportStep::from($data['step']));

        return back();
    }

    public function sendBack(int $id, Request $request, OrgScope $scope): RedirectResponse
    {
        $data = $request->validate([...PatientBillController::REASON_RULES, 'version' => ['required', 'integer', 'min:1']]);
        $this->reports->sendBack($scope, $id, (int) $data['version'], $data['reason']);

        return back();
    }

    public function correct(int $id, Request $request, OrgScope $scope): RedirectResponse
    {
        $this->reports->correct($scope, $id, $request->validate(PatientBillController::REASON_RULES)['reason']);

        return back();
    }

    public function discard(int $id, OrgScope $scope): RedirectResponse
    {
        $this->reports->discard($scope, $id);

        return back();
    }
}
