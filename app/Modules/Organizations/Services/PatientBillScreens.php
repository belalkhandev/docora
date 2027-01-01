<?php

namespace App\Modules\Organizations\Services;

use App\Modules\Appointments\Enums\VisitType;
use App\Modules\Desktop\Services\UnsentBills;
use App\Modules\Organizations\Enums\BillItemKind;
use App\Modules\Organizations\Enums\OrgCapability;
use App\Modules\Organizations\Enums\OrgPermission;
use App\Modules\Organizations\Enums\PatientPaymentMethod;
use App\Modules\Organizations\Models\LabOrder;
use App\Modules\Organizations\Models\PatientBill;
use App\Modules\Organizations\Models\PatientBillItem;
use App\Modules\Organizations\Models\PatientBillPayment;
use App\Modules\Organizations\Support\OrgScope;

/** What the bill screens of the website and the app show. */
final readonly class PatientBillScreens
{
    public const array RELATIONS = ['items.labOrders', 'payments.receiver:id,name', 'creator:id,name', 'canceller:id,name'];

    public function __construct(private PatientBillService $bills, private LabTestService $labTests, private UnsentBills $unsent, private PathologyCatalog $pathology) {}

    /**
     * What a new bill starts with, for an appointment or for somebody without one.
     *
     * @return array<string, mixed>
     */
    public function draft(OrgScope $scope, ?int $appointmentId): array
    {
        $appointment = $appointmentId === null ? null : $this->bills->appointment($scope, $appointmentId);

        return [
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
            'methods' => self::methods(),
            'canDiscount' => $scope->can(OrgPermission::BillsAdjust),
            'pathology' => $scope->organization->type->can(OrgCapability::Pathology) ? $this->pathology->billing($scope->organizationId()) : null,
        ];
    }

    /** @return array<string, mixed> */
    public function show(OrgScope $scope, int $id): array
    {
        $bill = $this->bills->find($scope->organizationId(), $id);

        return [
            'bill' => [
                ...self::bill($bill),
                'fee_also_on' => $this->bills->feeAlsoOn($bill),
            ],
            'methods' => self::methods(),
            'canAdjust' => $scope->can(OrgPermission::BillsAdjust),
            'pathology' => $scope->organization->type->can(OrgCapability::Pathology),
            'canOpenLab' => $scope->can(OrgPermission::LabManage),
            'canPrintReports' => $scope->can(OrgPermission::LabManage) && $scope->organization->type->can(OrgCapability::Pathology) && $this->bills->hasReports($bill),
        ];
    }

    /**
     * Everyone closes their own day; people with money reports see the whole organization.
     *
     * @return array<string, mixed>
     */
    public function closing(OrgScope $scope, ?string $date): array
    {
        $everyone = $scope->can(OrgPermission::BillsReport);
        abort_unless($everyone || $scope->can(OrgPermission::BillsManage), 403);

        $date ??= now()->toDateString();
        $userId = $everyone ? null : $scope->userId;

        return [
            'date' => $date,
            'today' => now()->toDateString(),
            'everyone' => $everyone,
            'methods' => self::methods(),
            'closing' => $this->bills->closing($scope->organizationId(), $date, $userId),
            'feesTakenTwice' => $this->bills->feesTakenTwice($scope->organizationId(), $date, $userId),
            'unsent' => $this->unsent->of($scope->organizationId(), $date, $userId),
        ];
    }

    /**
     * A bill with its lines and money, loaded with RELATIONS.
     *
     * @return array<string, mixed>
     */
    public static function bill(PatientBill $bill): array
    {
        return [
            ...self::row($bill),
            'appointment_id' => $bill->appointment_id,
            'patient_age' => $bill->patient_age,
            'patient_gender' => $bill->patient_gender,
            'referred_by' => $bill->referred_by,
            'delivery_at' => $bill->delivery_at?->toIso8601String(),
            'note' => $bill->note,
            'subtotal' => $bill->subtotal,
            'discount' => $bill->discount,
            'discount_reason' => $bill->discount_reason,
            'refunded' => $bill->refunded,
            'held' => $bill->held(),
            'created_by' => $bill->creator?->name,
            'cancelled_at' => $bill->cancelled_at?->toIso8601String(),
            'cancelled_by' => $bill->canceller?->name,
            'cancel_reason' => $bill->cancel_reason,
            'items' => $bill->items->map(fn (PatientBillItem $item): array => [
                ...$item->only(['id', 'name', 'quantity', 'unit_price', 'amount']),
                'kind' => $item->kind->value,
                'lab_status' => $item->kind === BillItemKind::Lab ? $item->labOrders->first()?->status->value : null,
                'tests' => $item->kind === BillItemKind::Package ? $item->labOrders->map(fn (LabOrder $order): array => ['name' => $order->name, 'status' => $order->status->value])->all() : [],
            ])->all(),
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
        ];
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
            'refunded' => $bill->refunded,
            'due' => $bill->due(),
            'created_at' => $bill->created_at->toIso8601String(),
        ];
    }

    /** @return list<array{value: string, label: string}> */
    private static function methods(): array
    {
        return array_map(fn (PatientPaymentMethod $method): array => ['value' => $method->value, 'label' => $method->label()], PatientPaymentMethod::cases());
    }
}
