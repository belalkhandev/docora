<?php

namespace App\Modules\Organizations\Http\Controllers;

use App\Modules\Organizations\Enums\LabDepartment;
use App\Modules\Organizations\Enums\LabOrderStatus;
use App\Modules\Organizations\Enums\LabReportStatus;
use App\Modules\Organizations\Enums\OrgCapability;
use App\Modules\Organizations\Enums\OrgPermission;
use App\Modules\Organizations\Services\LabOrderService;
use App\Modules\Organizations\Support\OrgScope;
use App\Support\Http\Paginate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

final class LabController extends Controller
{
    public function __construct(private readonly LabOrderService $orders) {}

    public function index(Request $request, OrgScope $scope): Response
    {
        $filters = $request->validate(self::filterRules());
        $page = $this->orders->paginate($scope->organizationId(), $filters['search'] ?? null, $filters['status'] ?? null, department: $filters['department'] ?? null);
        $isPathology = $scope->organization->type->can(OrgCapability::Pathology);

        return Inertia::render('Org/Lab/Index', [
            'orders' => array_map(LabOrderService::row(...), $page->items()),
            'pagination' => Paginate::meta($page),
            'filters' => ['search' => $filters['search'] ?? null, 'status' => $filters['status'] ?? null, 'department' => $filters['department'] ?? null],
            'pathology' => $isPathology ? [
                'counts' => $this->orders->counts($scope->organizationId()),
                'departments' => array_map(fn (LabDepartment $department): array => ['value' => $department->value, 'label' => $department->label()], LabDepartment::cases()),
            ] : null,
            'canPrice' => $scope->can(OrgPermission::LabPrices),
            'canBill' => $scope->can(OrgPermission::BillsManage),
        ]);
    }

    public function status(int $id, Request $request, OrgScope $scope): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::enum(LabOrderStatus::class)]]);
        $this->orders->move($scope, $id, LabOrderStatus::from($data['status']));

        return back();
    }

    public function upload(int $id, Request $request, OrgScope $scope): RedirectResponse
    {
        self::checkFile($request);
        $this->orders->report($scope, $id, $request->file('report'));

        return back();
    }

    public function report(int $id, OrgScope $scope): HttpResponse
    {
        return $this->orders->file($this->orders->forOrganization($scope->organizationId(), $id));
    }

    /** @return array<string, list<mixed>> */
    public static function filterRules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', Rule::in(['all', LabReportStatus::Submitted->value, ...array_column(LabOrderStatus::cases(), 'value')])],
            'department' => ['nullable', Rule::enum(LabDepartment::class)],
        ];
    }

    public static function checkFile(Request $request): void
    {
        $request->validate(
            ['report' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240']],
            ['report.mimes' => 'Choose a PDF or a JPG, PNG or WebP photo.', 'report.max' => 'The file must be 10 MB or smaller.', 'report.uploaded' => 'The file could not be uploaded. It must be 10 MB or smaller.'],
        );
    }
}
