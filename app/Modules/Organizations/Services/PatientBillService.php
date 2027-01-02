<?php

namespace App\Modules\Organizations\Services;

use App\Modules\Appointments\Models\Appointment;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Organizations\Data\PatientBillInputData;
use App\Modules\Organizations\Enums\BillItemKind;
use App\Modules\Organizations\Enums\LabOrderStatus;
use App\Modules\Organizations\Enums\MembershipStatus;
use App\Modules\Organizations\Enums\OrgCapability;
use App\Modules\Organizations\Enums\OrgPermission;
use App\Modules\Organizations\Enums\PatientPaymentMethod;
use App\Modules\Organizations\Models\LabOrder;
use App\Modules\Organizations\Models\LabPackage;
use App\Modules\Organizations\Models\LabTest;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationDoctor;
use App\Modules\Organizations\Models\PatientBill;
use App\Modules\Organizations\Models\PatientBillPayment;
use App\Modules\Organizations\Support\OfflineBill;
use App\Modules\Organizations\Support\OrgScope;
use App\Modules\Prescriptions\Enums\RxStatus;
use App\Modules\Prescriptions\Models\Prescription;
use App\Modules\Prescriptions\Models\PrescriptionInvestigation;
use App\Modules\Sms\Support\SmsNumbers;
use App\Support\RankedSearch;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Bills an organization gives its patients, and the money it takes for them. Docora records the money and never holds it.
 */
final readonly class PatientBillService
{
    public function __construct(private ManagedChambers $chambers, private OrgActivityLogger $activity, private LabTestService $labTests) {}

    /** @param  array{search?: ?string, state?: ?string, from?: ?string, to?: ?string}  $filters */
    public function paginate(int $organizationId, array $filters, int $perPage = 20): LengthAwarePaginator
    {
        return PatientBill::query()
            ->where('organization_id', $organizationId)
            ->tap(new RankedSearch($filters['search'] ?? null, fn (Builder $inner, string $pattern) => $inner->scopes(['matching' => $pattern])))
            ->when($filters['state'] ?? null, fn ($query, string $state) => match ($state) {
                'due' => $query->unpaid(),
                'paid' => $query->whereNull('cancelled_at')->whereColumn('paid', '>=', 'total'),
                'cancelled' => $query->whereNotNull('cancelled_at'),
                default => $query,
            })
            ->when($filters['from'] ?? null, fn ($query, string $from) => $query->where('created_at', '>=', $from.' 00:00:00'))
            ->when($filters['to'] ?? null, fn ($query, string $to) => $query->where('created_at', '<=', $to.' 23:59:59'))
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function find(int $organizationId, int $id): PatientBill
    {
        return PatientBill::query()->where('organization_id', $organizationId)->with(PatientBillScreens::RELATIONS)->findOrFail($id);
    }

    /**
     * The live bill of each appointment, for the appointment list.
     *
     * @param  list<int>  $appointmentIds
     * @return Collection<int, PatientBill>
     */
    public function forAppointments(int $organizationId, array $appointmentIds): Collection
    {
        return PatientBill::query()->where('organization_id', $organizationId)->whereIn('appointment_id', $appointmentIds)->whereNull('cancelled_at')->oldest('id')->get();
    }

    /** An appointment in a chamber this organization runs. */
    public function appointment(OrgScope $scope, int $id): Appointment
    {
        $this->chambers->scopeForAppointment($scope, $id);

        return Appointment::query()->with(['doctor', 'chamber'])->findOrFail($id);
    }

    public function hasReports(PatientBill $bill): bool
    {
        return LabOrder::query()->where('patient_bill_id', $bill->id)->reported()->whereHas('report')->exists();
    }

    /** @return list<array{name: string, phone: ?string, age: ?string, gender: ?string}> */
    public function patients(int $organizationId, ?string $term): array
    {
        return PatientBill::query()->where('organization_id', $organizationId)
            ->tap(new RankedSearch($term, ['patient_name', 'patient_phone']))
            ->latest('id')->limit(80)->get(['id', 'patient_name', 'patient_phone', 'patient_age', 'patient_gender'])
            ->unique(fn (PatientBill $bill): string => mb_strtolower($bill->patient_name).'|'.$bill->patient_phone)
            ->take(8)->values()
            ->map(fn (PatientBill $bill): array => ['name' => $bill->patient_name, 'phone' => $bill->patient_phone, 'age' => $bill->patient_age, 'gender' => $bill->patient_gender])->all();
    }

    /** @return list<array{id: int, name: string}> */
    public function doctors(int $organizationId): array
    {
        return OrganizationDoctor::query()->where('organization_id', $organizationId)->where('status', MembershipStatus::Active->value)->with('doctor')->get()
            ->map(fn (OrganizationDoctor $membership): array => ['id' => $membership->doctor_id, 'name' => $membership->doctor->fullName()])
            ->sortBy('name')->values()->all();
    }

    /**
     * The request key makes a double click, or a retry on a slow connection, return the bill it already made. The money of
     * a bill made without internet was taken already, so it is recorded on the day it was made and as it was made.
     */
    public function create(OrgScope $scope, PatientBillInputData $data, ?OfflineBill $offline = null): PatientBill
    {
        $organizationId = $scope->organizationId();
        $appointment = $data->appointment_id === null ? null : $this->appointment($scope, $data->appointment_id);
        $doctor = $appointment?->doctor ?? $this->doctor($organizationId, $data->doctor_id);
        $items = $this->priced($scope, $data->items, $offline);
        $isPathology = $scope->organization->type->can(OrgCapability::Pathology);
        $lines = array_map(fn (array $item): array => [
            'kind' => $item['kind'],
            'name' => trim($item['name']),
            'quantity' => (int) $item['quantity'],
            'unit_price' => (float) $item['unit_price'],
            'amount' => $this->money((int) $item['quantity'] * (float) $item['unit_price']),
        ], $items);
        $subtotal = $this->money(array_sum(array_column($lines, 'amount')));
        $discount = $this->money($data->discount);
        $total = $this->money($subtotal - $discount);

        if ($discount > 0 && ! $scope->can(OrgPermission::BillsAdjust)) {
            throw ValidationException::withMessages(['discount' => 'You are not allowed to give a discount.']);
        }

        if ($total < 0) {
            throw ValidationException::withMessages(['discount' => 'The discount is more than the bill.']);
        }

        return DB::transaction(function () use ($scope, $data, $offline, $organizationId, $appointment, $doctor, $items, $lines, $subtotal, $discount, $total, $isPathology): PatientBill {
            // One bill at a time per organization keeps the numbers in order and without gaps.
            Organization::query()->whereKey($organizationId)->lockForUpdate()->firstOrFail(['id']);

            $made = PatientBill::query()->where('organization_id', $organizationId)->where('request_key', $data->request_key)->first();

            if ($made !== null) {
                // It was saved, but the answer never arrived, so the desk gave a temporary receipt.
                if ($offline !== null && $made->temporary_number === null) {
                    $made->update(['temporary_number' => $offline->temporaryNumber]);
                }

                return $made;
            }

            if ($offline === null && $appointment !== null && in_array(BillItemKind::Consultation->value, array_column($lines, 'kind'), true)) {
                $this->refuseSecondFee($organizationId, $appointment->id);
            }

            $bill = PatientBill::query()->create([
                'organization_id' => $organizationId,
                'sequence' => (int) PatientBill::query()->where('organization_id', $organizationId)->max('sequence') + 1,
                'request_key' => $data->request_key,
                'temporary_number' => $offline?->temporaryNumber,
                'appointment_id' => $appointment?->id,
                'doctor_id' => $doctor?->id,
                'doctor_name' => $doctor?->fullName() ?? $offline?->doctorName,
                'referred_by' => $isPathology && filled($data->referred_by) ? trim($data->referred_by) : null,
                'delivery_at' => $isPathology ? $data->delivery_at ?? $this->deliveryAt($items, $offline) : null,
                'note' => $isPathology && filled($data->note) ? trim($data->note) : null,
                'patient_name' => trim($data->patient_name),
                'patient_phone' => $data->patient_phone === null ? null : (SmsNumbers::normalize($data->patient_phone) ?? $data->patient_phone),
                'patient_age' => $data->patient_age,
                'patient_gender' => $data->patient_gender,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'discount_reason' => $discount > 0 ? $data->discount_reason : null,
                'total' => $total,
                'created_by' => $scope->userId,
                ...($offline === null ? [] : ['created_at' => $offline->madeAt]),
            ]);
            $saved = $bill->items()->createMany($lines);

            foreach ($items as $index => $item) {
                foreach ($item['tests'] ?? [] as $test) {
                    $saved[$index]->labOrders()->create(['organization_id' => $organizationId, 'patient_bill_id' => $bill->id, 'lab_test_id' => $test->id, 'name' => $test->name, 'status' => LabOrderStatus::Ordered]);
                }
            }

            $this->log($scope, 'bill.created', $bill, $total);

            if ($data->pay_amount > 0) {
                $this->receive($scope, $bill, $data->request_key, $data->pay_amount, PatientPaymentMethod::from($data->pay_method ?? PatientPaymentMethod::Cash->value), $data->pay_reference, 'pay_amount', $offline);
            }

            return $bill;
        });
    }

    public function pay(OrgScope $scope, int $id, string $key, float $amount, PatientPaymentMethod $method, ?string $reference): void
    {
        $this->change($scope, $id, function (PatientBill $bill) use ($scope, $key, $amount, $method, $reference): void {
            if (! $this->recorded($bill, $key)) {
                $this->receive($scope, $bill, $key, $amount, $method, $reference, 'amount');
            }
        });
    }

    public function refund(OrgScope $scope, int $id, string $key, float $amount, PatientPaymentMethod $method, string $reason): void
    {
        $this->change($scope, $id, function (PatientBill $bill) use ($scope, $key, $amount, $method, $reason): void {
            if ($this->recorded($bill, $key)) {
                return;
            }

            $amount = $this->money($amount);

            if ($amount > $bill->held()) {
                throw ValidationException::withMessages(['amount' => sprintf('You can refund up to %s taka.', $this->format($bill->held()))]);
            }

            $bill->payments()->create(['organization_id' => $bill->organization_id, 'request_key' => $key, 'is_refund' => true, 'method' => $method, 'amount' => $amount, 'note' => $reason, 'received_by' => $scope->userId]);
            $bill->update(['refunded' => $this->money($bill->refunded + $amount)]);
            $this->log($scope, 'bill.refunded', $bill, $amount);
        });
    }

    /** Take money off what is still due. */
    public function discount(OrgScope $scope, int $id, float $amount, string $reason): void
    {
        $this->change($scope, $id, function (PatientBill $bill) use ($scope, $amount, $reason): void {
            $amount = $this->money($amount);

            if ($amount > $bill->due()) {
                throw ValidationException::withMessages(['amount' => sprintf('Only %s taka is still due.', $this->format($bill->due()))]);
            }

            $bill->update([
                'discount' => $this->money($bill->discount + $amount),
                'discount_reason' => mb_substr(implode('; ', array_filter([$bill->discount_reason, $reason])), 0, 255),
                'total' => $this->money($bill->total - $amount),
            ]);
            $this->log($scope, 'bill.discounted', $bill, $amount);
        });
    }

    public function cancel(OrgScope $scope, int $id, string $reason): void
    {
        $this->change($scope, $id, function (PatientBill $bill) use ($scope, $reason): void {
            if ($bill->held() > 0) {
                throw ValidationException::withMessages(['reason' => sprintf('Refund the %s taka taken for this bill first.', $this->format($bill->held()))]);
            }

            $bill->update(['cancelled_at' => now(), 'cancelled_by' => $scope->userId, 'cancel_reason' => $reason]);
            $this->log($scope, 'bill.cancelled', $bill, $bill->total);
        });
    }

    /**
     * The money taken on one day, by person and method. Without a user id it covers everyone.
     *
     * @return array{rows: list<array<string, mixed>>, methods: array<string, float>, received: float, refunded: float, net: float, bills: array{count: int, total: float, discount: float, due: float}}
     */
    public function closing(int $organizationId, string $date, ?int $userId): array
    {
        $range = [$date.' 00:00:00', $date.' 23:59:59'];
        $payments = PatientBillPayment::query()->where('organization_id', $organizationId)->whereBetween('created_at', $range)
            ->when($userId, fn ($query, int $id) => $query->where('received_by', $id))
            ->with('receiver:id,name')->get();
        $bills = PatientBill::query()->where('organization_id', $organizationId)->whereNull('cancelled_at')->whereBetween('created_at', $range)
            ->when($userId, fn ($query, int $id) => $query->where('created_by', $id))->get();
        $sums = function ($entries): array {
            $methods = [];

            foreach (PatientPaymentMethod::cases() as $method) {
                $methods[$method->value] = $this->money($entries->where('method', $method)->sum(fn (PatientBillPayment $entry): float => $entry->is_refund ? -$entry->amount : $entry->amount));
            }

            $received = $this->money($entries->where('is_refund', false)->sum('amount'));
            $refunded = $this->money($entries->where('is_refund', true)->sum('amount'));

            return ['methods' => $methods, 'received' => $received, 'refunded' => $refunded, 'net' => $this->money($received - $refunded)];
        };

        return [
            'rows' => $payments->groupBy(fn (PatientBillPayment $payment): int => (int) $payment->received_by)
                ->map(fn ($entries, int $id): array => ['id' => $id, 'name' => $entries->first()->receiver?->name ?? 'Removed staff', ...$sums($entries)])
                ->sortBy('name')->values()->all(),
            ...$sums($payments),
            'bills' => [
                'count' => $bills->count(),
                'total' => $this->money($bills->sum('total')),
                'discount' => $this->money($bills->sum('discount')),
                'due' => $this->money($bills->sum(fn (PatientBill $bill): float => $bill->due())),
            ],
        ];
    }

    /** Lock the bill, so two people at two desks never work from the same balance. */
    private function change(OrgScope $scope, int $id, callable $work): void
    {
        DB::transaction(function () use ($scope, $id, $work): void {
            $bill = PatientBill::query()->where('organization_id', $scope->organizationId())->lockForUpdate()->findOrFail($id);

            if ($bill->cancelled_at !== null) {
                throw ValidationException::withMessages(['amount' => 'This bill is cancelled.', 'reason' => 'This bill is cancelled.']);
            }

            $work($bill);
        });
    }

    private function receive(OrgScope $scope, PatientBill $bill, string $key, float $amount, PatientPaymentMethod $method, ?string $reference, string $field, ?OfflineBill $offline = null): void
    {
        $amount = $this->money($amount);

        if ($amount > $bill->due()) {
            throw ValidationException::withMessages([$field => sprintf('Only %s taka is still due.', $this->format($bill->due()))]);
        }

        $bill->payments()->create(['organization_id' => $bill->organization_id, 'request_key' => $key, 'method' => $method, 'amount' => $amount, 'reference' => $reference, 'received_by' => $scope->userId, ...($offline === null ? [] : ['created_at' => $offline->madeAt])]);
        $bill->update(['paid' => $this->money($bill->paid + $amount)]);
        $this->log($scope, 'bill.paid', $bill, $amount);
    }

    private function recorded(PatientBill $bill, string $key): bool
    {
        return PatientBillPayment::query()->where('organization_id', $bill->organization_id)->where('request_key', $key)->exists();
    }

    private function feeBill(int $organizationId, int $appointmentId): ?PatientBill
    {
        return PatientBill::query()->where('organization_id', $organizationId)->where('appointment_id', $appointmentId)->whereNull('cancelled_at')
            ->whereHas('items', fn ($query) => $query->where('kind', BillItemKind::Consultation->value))->first();
    }

    /**
     * Bills of a day whose doctor's fee is on another bill of the same appointment too.
     *
     * @return list<array{id: int, number: string, patient_name: string, also_on: list<string>}>
     */
    public function feesTakenTwice(int $organizationId, string $date, ?int $userId): array
    {
        $withFee = fn (): Builder => PatientBill::query()->where('organization_id', $organizationId)->whereNotNull('appointment_id')->whereNull('cancelled_at')
            ->whereHas('items', fn ($items) => $items->where('kind', BillItemKind::Consultation->value));

        return $withFee()->whereBetween('created_at', [$date.' 00:00:00', $date.' 23:59:59'])
            ->when($userId, fn (Builder $query, int $id) => $query->where('created_by', $id))
            ->whereIn('appointment_id', $withFee()->groupBy('appointment_id')->havingRaw('COUNT(*) > 1')->select('appointment_id'))
            ->oldest('id')->get()
            ->map(fn (PatientBill $bill): array => ['id' => $bill->id, 'number' => $bill->number(), 'patient_name' => $bill->patient_name, 'also_on' => $this->feeAlsoOn($bill)])->all();
    }

    /**
     * Other bills with the doctor's fee of the same appointment. Two desks without internet can both take it.
     *
     * @return list<string>
     */
    public function feeAlsoOn(PatientBill $bill): array
    {
        $hasFee = fn (Builder $query): Builder => $query->whereHas('items', fn ($items) => $items->where('kind', BillItemKind::Consultation->value));

        if ($bill->appointment_id === null || $bill->cancelled_at !== null || $hasFee(PatientBill::query()->whereKey($bill->id))->doesntExist()) {
            return [];
        }

        return $hasFee(PatientBill::query()->where('organization_id', $bill->organization_id)->where('appointment_id', $bill->appointment_id)->whereNull('cancelled_at')->whereKeyNot($bill->id))
            ->oldest('id')->get()->map(fn (PatientBill $other): string => $other->number())->all();
    }

    private function refuseSecondFee(int $organizationId, int $appointmentId): void
    {
        $existing = $this->feeBill($organizationId, $appointmentId);

        if ($existing !== null) {
            throw ValidationException::withMessages(['items' => "The doctor's fee for this appointment is already on bill {$existing->number()}."]);
        }
    }

    /**
     * Tests the doctor prescribed in this visit that are not on a bill yet, each with the organization's own test of the same name when it has one.
     *
     * @return list<array{name: string, test_id: int|null}>
     */
    public function prescribedTests(int $organizationId, Appointment $appointment): array
    {
        $offered = LabTest::query()->where('organization_id', $organizationId)->where('is_active', true)->get(['id', 'name'])
            ->mapWithKeys(fn (LabTest $test): array => [mb_strtolower($test->name) => $test->id]);

        $billed = LabOrder::query()->live()->whereHas('bill', fn ($bill) => $bill->where('organization_id', $organizationId)->where('appointment_id', $appointment->id))
            ->pluck('name')->map(fn (string $name): string => mb_strtolower($name))->all();

        return Prescription::query()
            ->where('appointment_id', $appointment->id)->where('doctor_id', $appointment->doctor_id)->where('status', RxStatus::Finalized->value)
            ->with('investigations.investigation')->get()
            ->flatMap(fn (Prescription $prescription) => $prescription->investigations->map(fn (PrescriptionInvestigation $row): string => trim($row->investigation->label())))
            ->unique(fn (string $name): string => mb_strtolower($name))
            ->reject(fn (string $name): bool => in_array(mb_strtolower($name), $billed, true))
            ->map(fn (string $name): array => ['name' => $name, 'test_id' => $offered[mb_strtolower($name)] ?? null])
            ->values()->all();
    }

    public function feeBilled(int $organizationId, int $appointmentId): bool
    {
        return $this->feeBill($organizationId, $appointmentId) !== null;
    }

    /**
     * Lab tests always cost what the test list says. A lower price is a discount, which has its own permission.
     *
     * @param  list<array<string, mixed>>  $items
     * @return list<array<string, mixed>>
     */
    private function priced(OrgScope $scope, array $items, ?OfflineBill $offline): array
    {
        $organizationId = $scope->organizationId();
        $isPathology = $scope->organization->type->can(OrgCapability::Pathology);
        $items = array_values($items);
        $ids = array_filter(array_column($items, 'lab_test_id'));
        $tests = $ids === [] ? collect() : LabTest::query()->where('organization_id', $organizationId)->when($offline === null, fn ($query) => $query->where('is_active', true))->whereIn('id', $ids)->get()->keyBy('id');
        $packages = $this->packages($scope, array_filter(array_column($items, 'lab_package_id')));

        $priced = array_map(function (array $item, int $index) use ($tests, $packages, $offline, $isPathology): array {
            if ($item['kind'] === BillItemKind::Package->value) {
                $package = $packages->get((int) ($item['lab_package_id'] ?? 0)) ?? throw ValidationException::withMessages(["items.{$index}.lab_package_id" => 'This package is no longer in your list.']);

                return ['kind' => $item['kind'], 'name' => $package->name, 'quantity' => 1, 'unit_price' => $package->price, 'tests' => $package->tests->all()];
            }

            if ($item['kind'] === BillItemKind::Accessory->value && ! $isPathology) {
                throw ValidationException::withMessages(["items.{$index}.kind" => 'Accessories are for diagnostic centres.']);
            }

            if ($item['kind'] !== BillItemKind::Lab->value) {
                return $item;
            }

            $test = $tests->get((int) $item['lab_test_id']) ?? throw ValidationException::withMessages(["items.{$index}.lab_test_id" => 'This test is no longer in your list.']);

            $price = $offline === null ? $test->price : (float) $item['unit_price'];

            if ($offline !== null && ! in_array($price, $this->labTests->pricesBefore($test, $offline->madeAt), true)) {
                throw ValidationException::withMessages(["items.{$index}.unit_price" => sprintf('%s costs %s taka in your list.', $test->name, $this->format($test->price))]);
            }

            return ['kind' => $item['kind'], 'name' => $test->name, 'quantity' => 1, 'unit_price' => $price, 'tests' => [$test]];
        }, $items, array_keys($items));

        if ($packages->isNotEmpty()) {
            $this->refuseRepeatedTests($priced);
        }

        return $priced;
    }

    /**
     * @param  list<int|string>  $ids
     * @return Collection<int, LabPackage>
     */
    private function packages(OrgScope $scope, array $ids): Collection
    {
        if ($ids === [] || ! $scope->organization->type->can(OrgCapability::Pathology)) {
            return new Collection;
        }

        return LabPackage::query()->where('organization_id', $scope->organizationId())->where('is_active', true)->whereIn('id', $ids)
            ->whereDoesntHave('tests', fn (Builder $test) => $test->where('is_active', false))->whereHas('tests')->with('tests')->get()->keyBy('id');
    }

    /** @param  list<array<string, mixed>>  $items */
    private function refuseRepeatedTests(array $items): void
    {
        $seen = [];

        foreach ($items as $index => $item) {
            foreach ($item['tests'] ?? [] as $test) {
                if (isset($seen[$test->id])) {
                    throw ValidationException::withMessages(["items.{$index}.name" => "{$test->name} is on this bill twice. Remove one of them."]);
                }

                $seen[$test->id] = true;
            }
        }
    }

    /** @param  list<array<string, mixed>>  $items */
    private function deliveryAt(array $items, ?OfflineBill $offline): ?CarbonImmutable
    {
        $hours = max([0, ...array_map(fn (LabTest $test): int => (int) $test->report_hours, array_merge(...array_map(fn (array $item): array => $item['tests'] ?? [], $items)))]);

        return $hours === 0 ? null : ($offline?->madeAt ?? CarbonImmutable::now())->addHours($hours);
    }

    private function doctor(int $organizationId, ?int $id): ?Doctor
    {
        if ($id === null) {
            return null;
        }

        return OrganizationDoctor::query()->where('organization_id', $organizationId)->where('doctor_id', $id)->where('status', MembershipStatus::Active->value)->with('doctor')->first()?->doctor
            ?? throw ValidationException::withMessages(['doctor_id' => 'Pick a doctor of your organization.']);
    }

    private function log(OrgScope $scope, string $action, PatientBill $bill, float $amount): void
    {
        $this->activity->log($bill->organization_id, $scope->userId, $action, $bill, ['number' => $bill->number(), 'amount' => $amount]);
    }

    private function money(float|int $amount): float
    {
        return round((float) $amount, 2);
    }

    private function format(float $amount): string
    {
        return rtrim(rtrim(number_format($amount, 2), '0'), '.');
    }
}
