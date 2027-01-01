<?php

namespace App\Modules\Organizations\Http\Controllers;

use App\Modules\Organizations\Data\PatientBillInputData;
use App\Modules\Organizations\Enums\OrgCapability;
use App\Modules\Organizations\Enums\PatientPaymentMethod;
use App\Modules\Organizations\Services\PatientBillScreens;
use App\Modules\Organizations\Services\PatientBillService;
use App\Modules\Organizations\Support\OrgScope;
use App\Support\Http\Paginate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Inertia\Inertia;
use Inertia\Response;

final class PatientBillController extends Controller
{
    public const array FILTER_RULES = [
        'search' => ['nullable', 'string', 'max:120'],
        'state' => ['nullable', 'in:due,paid,cancelled'],
        'from' => ['nullable', 'date_format:Y-m-d'],
        'to' => ['nullable', 'date_format:Y-m-d'],
    ];

    public const array CLOSING_RULES = ['date' => ['nullable', 'date_format:Y-m-d']];

    public const array REASON_RULES = ['reason' => ['required', 'string', 'min:3', 'max:200']];

    public function __construct(private readonly PatientBillService $bills, private readonly PatientBillScreens $screens) {}

    public function patients(Request $request, OrgScope $scope): JsonResponse
    {
        return response()->json($this->bills->patients($scope->organizationId(), mb_substr($request->string('q')->trim()->toString(), 0, 120)));
    }

    public function index(Request $request, OrgScope $scope): Response
    {
        $filters = $request->validate(self::FILTER_RULES);
        $page = $this->bills->paginate($scope->organizationId(), $filters);

        return Inertia::render('Org/Bills/Index', [
            'bills' => array_map(PatientBillScreens::row(...), $page->items()),
            'pagination' => Paginate::meta($page),
            'filters' => ['search' => $filters['search'] ?? null, 'state' => $filters['state'] ?? null, 'from' => $filters['from'] ?? null, 'to' => $filters['to'] ?? null],
            'pathology' => $scope->organization->type->can(OrgCapability::Pathology),
        ]);
    }

    public function create(Request $request, OrgScope $scope): Response
    {
        $id = $request->validate(['appointment' => ['nullable', 'integer']])['appointment'] ?? null;

        return Inertia::render('Org/Bills/New', $this->screens->draft($scope, $id === null ? null : (int) $id));
    }

    public function store(PatientBillInputData $data, OrgScope $scope): JsonResponse
    {
        return response()->json(['id' => $this->bills->create($scope, $data)->id], 201);
    }

    public function show(int $id, OrgScope $scope): Response
    {
        return Inertia::render('Org/Bills/Show', $this->screens->show($scope, $id));
    }

    public function receipt(int $id, Request $request, OrgScope $scope): View
    {
        $isInvoice = $request->query('paper') !== '80mm' && $scope->organization->type->can(OrgCapability::Pathology);

        return view($isInvoice ? 'organizations::invoice' : 'organizations::receipt', [
            'bill' => $this->bills->find($scope->organizationId(), $id),
            'letterhead' => $scope->organization->receiptHead(),
            'narrow' => $request->query('paper') === '80mm',
        ]);
    }

    public function pay(int $id, Request $request, OrgScope $scope): RedirectResponse
    {
        $data = $request->validate([...self::moneyRules(), 'reference' => ['nullable', 'string', 'max:60']]);
        $this->bills->pay($scope, $id, $data['request_key'], (float) $data['amount'], PatientPaymentMethod::from($data['method']), $data['reference'] ?? null);

        return back();
    }

    public function refund(int $id, Request $request, OrgScope $scope): RedirectResponse
    {
        $data = $request->validate([...self::moneyRules(), ...self::REASON_RULES]);
        $this->bills->refund($scope, $id, $data['request_key'], (float) $data['amount'], PatientPaymentMethod::from($data['method']), $data['reason']);

        return back();
    }

    public function discount(int $id, Request $request, OrgScope $scope): RedirectResponse
    {
        $data = $request->validate(['amount' => self::moneyRules()['amount'], ...self::REASON_RULES]);
        $this->bills->discount($scope, $id, (float) $data['amount'], $data['reason']);

        return back();
    }

    public function cancel(int $id, Request $request, OrgScope $scope): RedirectResponse
    {
        $this->bills->cancel($scope, $id, $request->validate(self::REASON_RULES)['reason']);

        return back();
    }

    public function closing(Request $request, OrgScope $scope): Response
    {
        return Inertia::render('Org/Bills/Closing', $this->screens->closing($scope, $request->validate(self::CLOSING_RULES)['date'] ?? null));
    }

    /** @return array<string, list<mixed>> */
    public static function moneyRules(): array
    {
        return [
            'request_key' => ['required', 'uuid'],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:100000000'],
            'method' => ['required', Rule::enum(PatientPaymentMethod::class)],
        ];
    }
}
