<?php

namespace App\Modules\Billing\Services;

use App\Modules\Billing\Enums\Feature;
use App\Modules\Billing\Enums\InvoiceStatus;
use App\Modules\Billing\Enums\Product;
use App\Modules\Billing\Models\DoctorInvoice;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Organizations\Services\OrganizationDirectory;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final readonly class DoctorBillingService
{
    public function __construct(private DoctorAccess $access, private PricingService $pricing, private OrganizationDirectory $organizations) {}

    public function prices(): array
    {
        return [
            'profile' => $this->pricing->quote(Product::Profile)->final,
            'appointments' => $this->pricing->quote(Product::Appointments)->final,
            'prescriptions' => $this->pricing->quote(Product::Prescriptions)->final,
            'profileTerm' => $this->profileTerm(),
            'original' => [
                'profile' => $this->pricing->quote(Product::Profile)->base,
                'appointments' => $this->pricing->quote(Product::Appointments)->base,
                'prescriptions' => $this->pricing->quote(Product::Prescriptions)->base,
            ],            'maxMonths' => (int) config('billing.max_months'),
        ];
    }

    public function profileTerm(): string
    {
        return $this->pricing->quote(Product::Profile)->term;
    }

    /** @param list<string> $features */
    public function quote(Doctor $doctor, array $features, int $months): array
    {
        $features = $this->normalize($features);
        $items = [];

        if ($doctor->profile_paid_at === null) {
            $items[] = ['key' => 'profile', 'label' => $this->profileTerm() === 'yearly' ? 'Doctor profile (yearly)' : 'Doctor profile (one time)', 'months' => null, 'amount' => $this->pricing->quote(Product::Profile)->final];
        }

        foreach (Feature::cases() as $feature) {
            if (in_array($feature->value, $features, true)) {
                $items[] = [
                    'key' => $feature->value,
                    'label' => $feature === Feature::Prescriptions ? 'Prescriptions + Appointments' : $feature->label(),
                    'months' => $months,
                    'amount' => round($this->pricing->quote(Product::from($feature->value))->final * $months, 2),
                ];
            }
        }

        return $items;
    }

    /**
     * Appointments come free with prescriptions, so they are never billed on their own alongside it.
     *
     * @param  list<string>  $features
     * @return list<string>
     */
    private function normalize(array $features): array
    {
        return in_array(Feature::Prescriptions->value, $features, true)
            ? array_values(array_diff($features, [Feature::Appointments->value]))
            : $features;
    }

    /**
     * The invoice lines for a payment, after checking that the doctor may pay for them now.
     *
     * @param  list<string>  $features
     */
    public function payableItems(Doctor $doctor, array $features, int $months): array
    {
        if ($this->access->pendingInvoice($doctor) !== null) {
            throw ValidationException::withMessages(['transaction_ref' => 'You already have a payment waiting for review.']);
        }

        $features = $this->normalize($features);
        $first = $doctor->profile_paid_at === null;

        if ($first && $this->access->gaps($doctor) !== []) {
            throw ValidationException::withMessages(['transaction_ref' => 'Complete your profile before paying.']);
        }

        $items = $this->quote($doctor, $features, $months);

        if ($items === []) {
            throw ValidationException::withMessages(['features' => 'Choose at least one feature.']);
        }

        if (! $first) {
            foreach (Feature::cases() as $feature) {
                $state = $this->access->featureState($doctor, $feature);

                if (in_array($feature->value, $features, true) && ! $state['renewable']) {
                    throw ValidationException::withMessages(['features' => $feature->label().' can be renewed from '.Carbon::parse($state['opensOn'])->format('j M Y').'.']);
                }
            }
        }

        return $items;
    }

    /** @param list<string> $features */
    public function submit(Doctor $doctor, array $features, int $months, string $method, string $reference, array $details = [], ?UploadedFile $attachment = null): DoctorInvoice
    {
        $items = $this->payableItems($doctor, $features, $months);
        $first = $doctor->profile_paid_at === null;
        $path = $attachment?->store("billing/{$doctor->id}", 'local');

        if ($path === false) {
            throw ValidationException::withMessages(['attachment' => 'The file could not be saved. Please try again.']);
        }

        return DB::transaction(function () use ($doctor, $items, $first, $method, $reference, $details, $path): DoctorInvoice {
            $invoice = DoctorInvoice::query()->create([
                'doctor_id' => $doctor->id,
                'number' => 'TMP'.Str::random(18),
                'kind' => $first ? 'onboarding' : 'renewal',
                'items' => $items,
                'total' => round(array_sum(array_column($items, 'amount')), 2),
                'method' => $method,
                'transaction_ref' => $reference,
                'sender_phone' => $details['sender_phone'] ?? null,
                'bank_name' => $details['bank_name'] ?? null,
                'account_name' => $details['account_name'] ?? null,
                'account_no' => $details['account_no'] ?? null,
                'attachment_path' => $path,
            ]);

            return $this->number($invoice);
        });
    }

    /**
     * Record money a payment gateway has confirmed and open what it paid for. With a problem to look into, the invoice
     * waits for the team instead.
     */
    public function recordOnline(int $doctorId, array $items, float $total, string $reference, ?string $problem): DoctorInvoice
    {
        return DB::transaction(function () use ($doctorId, $items, $total, $reference, $problem): DoctorInvoice {
            $doctor = Doctor::query()->whereKey($doctorId)->lockForUpdate()->firstOrFail();

            $invoice = $this->number(DoctorInvoice::query()->create([
                'doctor_id' => $doctor->id,
                'number' => 'TMP'.Str::random(18),
                'kind' => $doctor->profile_paid_at === null ? 'onboarding' : 'renewal',
                'status' => $problem === null ? InvoiceStatus::Paid : InvoiceStatus::Pending,
                'items' => $items,
                'total' => $total,
                'method' => 'eps',
                'transaction_ref' => $reference,
                'note' => $problem,
                'paid_at' => $problem === null ? now() : null,
            ]));

            if ($problem === null) {
                $this->apply($invoice);
            }

            return $invoice;
        });
    }

    private function number(DoctorInvoice $invoice): DoctorInvoice
    {
        $invoice->update(['number' => sprintf('INV-%s-%05d', now()->format('Ym'), $invoice->id)]);

        return $invoice;
    }

    public function history(int $doctorId, int $limit = 30): array
    {
        return DoctorInvoice::query()
            ->where('doctor_id', $doctorId)
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->map(fn (DoctorInvoice $invoice): array => [
                'id' => $invoice->id,
                'number' => $invoice->number,
                'status' => $invoice->status->value,
                'total' => $invoice->total,
                'method' => $invoice->method,
                'reference' => $invoice->transaction_ref,
                'note' => $invoice->note,
                'items' => $invoice->items,
                'senderPhone' => $invoice->sender_phone,
                'bankName' => $invoice->bank_name,
                'accountName' => $invoice->account_name,
                'accountNo' => $invoice->account_no,
                'hasAttachment' => $invoice->attachment_path !== null,
                'createdAt' => $invoice->created_at->toIso8601String(),
            ])
            ->all();
    }

    public function paginate(?string $status, int $page, int $perPage = 30): LengthAwarePaginator
    {
        return DoctorInvoice::query()
            ->with('doctor:id,title,first_name,last_name,phone,status,registration_number')
            ->when(InvoiceStatus::tryFrom((string) $status), fn ($query, InvoiceStatus $value) => $query->where('status', $value->value))
            ->orderByRaw("status = 'pending' DESC")
            ->orderByDesc('id')
            ->paginate($perPage, ['*'], 'page', $page);
    }

    public function review(int $id, int $adminId, bool $approve, ?string $note): bool
    {
        return DB::transaction(function () use ($id, $adminId, $approve, $note): bool {
            $invoice = DoctorInvoice::query()->whereKey($id)->lockForUpdate()->firstOrFail();

            if ($invoice->status !== InvoiceStatus::Pending) {
                return false;
            }

            $invoice->update([
                'status' => $approve ? InvoiceStatus::Paid : InvoiceStatus::Rejected,
                'note' => $note,
                'reviewed_by' => $adminId,
                'reviewed_at' => now(),
                'paid_at' => $approve ? now() : null,
            ]);

            if ($approve) {
                $this->apply($invoice);
            }

            return true;
        });
    }

    public function expire(): int
    {
        // Doctors whose appointments come from an organization seat keep booking open while the seat counts.
        $seated = $this->organizations->doctorIdsWithActiveSeat(Feature::Appointments);

        return Doctor::query()
            ->where('accepts_appointments', true)
            ->where(fn ($query) => $query->whereNull('appointments_until')->orWhere('appointments_until', '<', now()->subDays((int) config('billing.grace_days'))))
            ->when($seated !== [], fn ($query) => $query->whereNotIn('id', $seated))
            ->update(['accepts_appointments' => false]);
    }

    /**
     * Run the expiry rule for one doctor right away, for when a seat is freed or an organization stops paying.
     */
    public function recheck(int $doctorId): void
    {
        $doctor = Doctor::query()->find($doctorId);

        if ($doctor === null || ! $doctor->accepts_appointments) {
            return;
        }

        $until = $this->access->effectiveUntil($doctor, Feature::Appointments);

        if ($until === null || $until->copy()->addDays((int) config('billing.grace_days'))->isPast()) {
            $doctor->update(['accepts_appointments' => false]);
        }
    }

    private function apply(DoctorInvoice $invoice): void
    {
        $doctor = Doctor::query()->whereKey($invoice->doctor_id)->lockForUpdate()->firstOrFail();
        $changes = [];

        foreach ($invoice->items as $item) {
            if ($item['key'] === 'profile') {
                $changes['profile_paid_at'] = $doctor->profile_paid_at ?? now();

                continue;
            }

            $feature = Feature::tryFrom($item['key']);

            if ($feature === null) {
                continue;
            }

            $covered = $feature === Feature::Prescriptions ? [Feature::Prescriptions, Feature::Appointments] : [$feature];

            foreach ($covered as $granted) {
                $current = $doctor->getAttribute($granted->column());
                $base = $current !== null && $current->isFuture() ? $current : now();
                $changes[$granted->column()] = $base->copy()->addMonths((int) $item['months']);

                if ($granted === Feature::Appointments) {
                    $changes['accepts_appointments'] = true;
                }
            }
        }

        $doctor->update($changes);
    }
}
