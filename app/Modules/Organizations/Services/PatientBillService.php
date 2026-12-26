<?php

namespace App\Modules\Organizations\Services;

use App\Modules\Appointments\Models\Appointment;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Organizations\Data\PatientBillInputData;
use App\Modules\Organizations\Enums\BillItemKind;
use App\Modules\Organizations\Enums\MembershipStatus;
use App\Modules\Organizations\Enums\OrgPermission;
use App\Modules\Organizations\Enums\PatientPaymentMethod;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationDoctor;
use App\Modules\Organizations\Models\PatientBill;
use App\Modules\Organizations\Models\PatientBillPayment;
use App\Modules\Organizations\Support\OrgScope;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Bills an organization gives its patients, and the money it takes for them. Docora records the money and never holds it.
 */
final readonly class PatientBillService
{
    public function __construct(private ManagedChambers $chambers, private OrgActivityLogger $activity) {}

    /** @param  array{search?: ?string, state?: ?string, from?: ?string, to?: ?string}  $filters */
    public function paginate(int $organizationId, array $filters, int $perPage = 20): LengthAwarePaginator
    {
        $search = trim((string) ($filters['search'] ?? ''));

        return PatientBill::query()
            ->where('organization_id', $organizationId)
            ->when($search !== '', function ($query) use ($search): void {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $query->where(fn ($inner) => $inner
                    ->where('patient_name', 'like', $like)
                    ->orWhere('patient_phone', 'like', $like)
                    ->when(preg_match('/^(?:b-?)?0*(\d{1,9})$/i', $search, $match) === 1, fn ($number) => $number->orWhere('sequence', (int) $match[1])));
            })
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
        return PatientBill::query()->where('organization_id', $organizationId)->with(['items', 'payments.receiver:id,name', 'creator:id,name', 'canceller:id,name'])->findOrFail($id);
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

    /** @return list<array{id: int, name: string}> */
    public function doctors(int $organizationId): array
    {
        return OrganizationDoctor::query()->where('organization_id', $organizationId)->where('status', MembershipStatus::Active->value)->with('doctor')->get()
            ->map(fn (OrganizationDoctor $membership): array => ['id' => $membership->doctor_id, 'name' => $membership->doctor->fullName()])
            ->sortBy('name')->values()->all();
    }

    /** The request key makes a double click, or a retry on a slow connection, return the bill it already made. */
    public function create(OrgScope $scope, PatientBillInputData $data): PatientBill
    {
        $organizationId = $scope->organizationId();
        $appointment = $data->appointment_id === null ? null : $this->appointment($scope, $data->appointment_id);
        $doctor = $appointment?->doctor ?? $this->doctor($organizationId, $data->doctor_id);
        $lines = array_map(fn (array $item): array => [
            'kind' => $item['kind'],
            'name' => trim($item['name']),
            'quantity' => (int) $item['quantity'],
            'unit_price' => (float) $item['unit_price'],
            'amount' => $this->money((int) $item['quantity'] * (float) $item['unit_price']),
        ], $data->items);
        $subtotal = $this->money(array_sum(array_column($lines, 'amount')));
        $discount = $this->money($data->discount);
        $total = $this->money($subtotal - $discount);

        if ($discount > 0 && ! $scope->can(OrgPermission::BillsAdjust)) {
            throw ValidationException::withMessages(['discount' => 'You are not allowed to give a discount.']);
        }

        if ($total < 0) {
            throw ValidationException::withMessages(['discount' => 'The discount is more than the bill.']);
        }

        return DB::transaction(function () use ($scope, $data, $organizationId, $appointment, $doctor, $lines, $subtotal, $discount, $total): PatientBill {
            // One bill at a time per organization keeps the numbers in order and without gaps.
            Organization::query()->whereKey($organizationId)->lockForUpdate()->firstOrFail(['id']);

            $made = PatientBill::query()->where('organization_id', $organizationId)->where('request_key', $data->request_key)->first();

            if ($made !== null) {
                return $made;
            }

            if ($appointment !== null && in_array(BillItemKind::Consultation->value, array_column($lines, 'kind'), true)) {
                $this->refuseSecondFee($organizationId, $appointment->id);
            }

            $bill = PatientBill::query()->create([
                'organization_id' => $organizationId,
                'sequence' => (int) PatientBill::query()->where('organization_id', $organizationId)->max('sequence') + 1,
                'request_key' => $data->request_key,
                'appointment_id' => $appointment?->id,
                'doctor_id' => $doctor?->id,
                'doctor_name' => $doctor?->fullName(),
                'patient_name' => trim($data->patient_name),
                'patient_phone' => $data->patient_phone,
                'patient_age' => $data->patient_age,
                'patient_gender' => $data->patient_gender,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'discount_reason' => $discount > 0 ? $data->discount_reason : null,
                'total' => $total,
                'created_by' => $scope->userId,
            ]);
            $bill->items()->createMany($lines);
            $this->log($scope, 'bill.created', $bill, $total);

            if ($data->pay_amount > 0) {
                $this->receive($scope, $bill, $data->request_key, $data->pay_amount, PatientPaymentMethod::from($data->pay_method ?? PatientPaymentMethod::Cash->value), $data->pay_reference, 'pay_amount');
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

    private function receive(OrgScope $scope, PatientBill $bill, string $key, float $amount, PatientPaymentMethod $method, ?string $reference, string $field): void
    {
        $amount = $this->money($amount);

        if ($amount > $bill->due()) {
            throw ValidationException::withMessages([$field => sprintf('Only %s taka is still due.', $this->format($bill->due()))]);
        }

        $bill->payments()->create(['organization_id' => $bill->organization_id, 'request_key' => $key, 'method' => $method, 'amount' => $amount, 'reference' => $reference, 'received_by' => $scope->userId]);
        $bill->update(['paid' => $this->money($bill->paid + $amount)]);
        $this->log($scope, 'bill.paid', $bill, $amount);
    }

    private function recorded(PatientBill $bill, string $key): bool
    {
        return PatientBillPayment::query()->where('organization_id', $bill->organization_id)->where('request_key', $key)->exists();
    }

    private function refuseSecondFee(int $organizationId, int $appointmentId): void
    {
        $existing = $this->forAppointments($organizationId, [$appointmentId])->first(fn (PatientBill $bill): bool => $bill->items()->where('kind', BillItemKind::Consultation->value)->exists());

        if ($existing !== null) {
            throw ValidationException::withMessages(['items' => "The doctor's fee for this appointment is already on bill {$existing->number()}."]);
        }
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
