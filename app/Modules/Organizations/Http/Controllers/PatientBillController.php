<?php

namespace App\Modules\Organizations\Http\Controllers;

use App\Modules\Appointments\Enums\VisitType;
use App\Modules\Desktop\Services\UnsentBills;
use App\Modules\Organizations\Data\PatientBillInputData;
use App\Modules\Organizations\Enums\OrgPermission;
use App\Modules\Organizations\Enums\PatientPaymentMethod;
use App\Modules\Organizations\Models\PatientBill;
use App\Modules\Organizations\Models\PatientBillItem;
use App\Modules\Organizations\Models\PatientBillPayment;
use App\Modules\Organizations\Services\LabTestService;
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
    public function __construct(private readonly PatientBillService $bills, private readonly LabTestService $labTests, private readonly UnsentBills $unsent) {}

    public function index(Request $request, OrgScope $scope): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'state' => ['nullable', 'in:due,paid,cancelled'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $page = $this->bills->paginate($scope->organizationId(), $filters);

        return Inertia::render('Org/Bills/Index', [
            'bills' => array_map(self::row(...), $page->items()),
            'pagination' => Paginate::meta($page),
            'filters' => ['search' => $filters['search'] ?? null, 'state' => $filters['state'] ?? null, 'from' => $filters['from'] ?? null, 'to' => $filters['to'] ?? null],
        ]);
    }

    public function create(Request $request, OrgScope $scope): Response
    {
        $id = $request->validate(['appointment' => ['nullable', 'integer']])['appointment'] ?? null;
        $appointment = $id === null ? null : $this->bills->appointment($scope, (int) $id);

        return Inertia::render('Org/Bills/New', [
            'appointment' => $appointment === null ? null : [
                'id' => $appointment->id,
                'reference' => $appointment->reference,
                'doctor_id' => $appointment->doctor_id,
                'doctor_name' => $appointment->doctor->fullName(),
                'patient_name' => $appointment->patient_name,
                'patient_phone' => $appointment->patient_phone,
                'patient_age' => match (true) {
                    $appointment->patient_age > 0 => "{$appointment->patient_age} years",
                    $appointment->patient_age_months > 0 => "{$appointment->patient_age_months} months",
                    default => "{$appointment->patient_age_days} days",
                },
                'patient_gender' => $appointment->patient_gender,
                // Chambers have one fee, for a full visit. What a report or follow-up costs is up to the front desk.
                'fee_billed' => $this->bills->feeBilled($scope->organizationId(), $appointment->id),
                'prescribed' => $this->bills->prescribedTests($scope->organizationId(), $appointment),
                'fee' => $appointment->visit_type === VisitType::New ? $appointment->chamber->fee : null,
            ],
            'doctors' => $this->bills->doctors($scope->organizationId()),
            'labTests' => $this->labTests->offered($scope->organizationId()),
            'methods' => $this->methods(),
            'canDiscount' => $scope->can(OrgPermission::BillsAdjust),
        ]);
    }

    public function store(PatientBillInputData $data, OrgScope $scope): JsonResponse
    {
        return response()->json(['id' => $this->bills->create($scope, $data)->id], 201);
    }

    public function show(int $id, OrgScope $scope): Response
    {
        $bill = $this->bills->find($scope->organizationId(), $id);

        return Inertia::render('Org/Bills/Show', [
            'bill' => [
                ...self::row($bill),
                'appointment_id' => $bill->appointment_id,
                'fee_also_on' => $this->bills->feeAlsoOn($bill),
                'patient_age' => $bill->patient_age,
                'patient_gender' => $bill->patient_gender,
                'subtotal' => $bill->subtotal,
                'discount' => $bill->discount,
                'discount_reason' => $bill->discount_reason,
                'refunded' => $bill->refunded,
                'held' => $bill->held(),
                'created_by' => $bill->creator?->name,
                'cancelled_at' => $bill->cancelled_at?->toIso8601String(),
                'cancelled_by' => $bill->canceller?->name,
                'cancel_reason' => $bill->cancel_reason,
                'items' => $bill->items->map(fn (PatientBillItem $item): array => [...$item->only(['id', 'name', 'quantity', 'unit_price', 'amount']), 'lab_status' => $item->labOrder?->status->value])->all(),
                'payments' => $bill->payments->map(fn (PatientBillPayment $payment): array => [
                    'id' => $payment->id,
                    'is_refund' => $payment->is_refund,
                    'method' => $payment->method->label(),
                    'amount' => $payment->amount,
                    'reference' => $payment->reference,
                    'note' => $payment->note,
                    'by' => $payment->receiver?->name,
                    'created_at' => $payment->created_at->toIso8601String(),
                ])->all(),
            ],
            'methods' => $this->methods(),
            'canAdjust' => $scope->can(OrgPermission::BillsAdjust),
        ]);
    }

    public function receipt(int $id, Request $request, OrgScope $scope): View
    {
        return view('organizations::receipt', [
            'bill' => $this->bills->find($scope->organizationId(), $id),
            'letterhead' => $scope->organization->receiptHead(),
            'narrow' => $request->query('paper') === '80mm',
        ]);
    }

    public function pay(int $id, Request $request, OrgScope $scope): RedirectResponse
    {
        $data = $request->validate([...$this->moneyRules(), 'reference' => ['nullable', 'string', 'max:60']]);
        $this->bills->pay($scope, $id, $data['request_key'], (float) $data['amount'], PatientPaymentMethod::from($data['method']), $data['reference'] ?? null);

        return back();
    }

    public function refund(int $id, Request $request, OrgScope $scope): RedirectResponse
    {
        $data = $request->validate([...$this->moneyRules(), ...$this->reasonRules()]);
        $this->bills->refund($scope, $id, $data['request_key'], (float) $data['amount'], PatientPaymentMethod::from($data['method']), $data['reason']);

        return back();
    }

    public function discount(int $id, Request $request, OrgScope $scope): RedirectResponse
    {
        $data = $request->validate(['amount' => $this->moneyRules()['amount'], ...$this->reasonRules()]);
        $this->bills->discount($scope, $id, (float) $data['amount'], $data['reason']);

        return back();
    }

    public function cancel(int $id, Request $request, OrgScope $scope): RedirectResponse
    {
        $this->bills->cancel($scope, $id, $request->validate($this->reasonRules())['reason']);

        return back();
    }

    /** Everyone closes their own day; people with money reports see the whole organization. */
    public function closing(Request $request, OrgScope $scope): Response
    {
        $everyone = $scope->can(OrgPermission::BillsReport);
        abort_unless($everyone || $scope->can(OrgPermission::BillsManage), 403);

        $date = $request->validate(['date' => ['nullable', 'date_format:Y-m-d']])['date'] ?? now()->toDateString();

        $userId = $everyone ? null : $scope->userId;

        return Inertia::render('Org/Bills/Closing', [
            'date' => $date,
            'today' => now()->toDateString(),
            'everyone' => $everyone,
            'methods' => $this->methods(),
            'closing' => $this->bills->closing($scope->organizationId(), $date, $userId),
            'feesTakenTwice' => $this->bills->feesTakenTwice($scope->organizationId(), $date, $userId),
            'unsent' => $this->unsent->of($scope->organizationId(), $date, $userId),
        ]);
    }

    /** @return array<string, mixed> */
    public static function row(PatientBill $bill): array
    {
        return [
            'id' => $bill->id,
            'number' => $bill->number(),
            'temporary_number' => $bill->temporary_number,
            'state' => $bill->state(),
            'patient_name' => $bill->patient_name,
            'patient_phone' => $bill->patient_phone,
            'doctor_name' => $bill->doctor_name,
            'total' => $bill->total,
            'paid' => $bill->paid,
            'due' => $bill->due(),
            'created_at' => $bill->created_at->toIso8601String(),
        ];
    }

    /** @return list<array{value: string, label: string}> */
    private function methods(): array
    {
        return array_map(fn (PatientPaymentMethod $method): array => ['value' => $method->value, 'label' => $method->label()], PatientPaymentMethod::cases());
    }

    /** @return array<string, list<mixed>> */
    private function moneyRules(): array
    {
        return [
            'request_key' => ['required', 'uuid'],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:100000000'],
            'method' => ['required', Rule::enum(PatientPaymentMethod::class)],
        ];
    }

    /** @return array<string, list<string>> */
    private function reasonRules(): array
    {
        return ['reason' => ['required', 'string', 'min:3', 'max:200']];
    }
}
