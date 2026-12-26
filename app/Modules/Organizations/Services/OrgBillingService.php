<?php

namespace App\Modules\Organizations\Services;

use App\Modules\Billing\Enums\Feature;
use App\Modules\Billing\Enums\InvoiceStatus;
use App\Modules\Billing\Services\DoctorBillingService;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Organizations\Enums\MembershipStatus;
use App\Modules\Organizations\Enums\OrganizationStatus;
use App\Modules\Organizations\Enums\OrgRole;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationDoctor;
use App\Modules\Organizations\Models\OrganizationInvoice;
use App\Modules\Organizations\Models\OrganizationSubscription;
use App\Modules\Organizations\Support\OrgScope;
use App\Modules\Sms\Enums\SmsKind;
use App\Modules\Sms\Services\SmsService;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Seats: an organization pays (online, or by hand with admin approval) for a pool of seats per feature and period,
 * then gives each seat to one member doctor at a time.
 */
final readonly class OrgBillingService
{
    public function __construct(
        private OrgPricingService $pricing,
        private OrganizationDirectory $directory,
        private OrgActivityLogger $activity,
        private DoctorBillingService $doctorBilling,
        private SmsService $sms,
    ) {}

    /** @return Collection<int, OrganizationSubscription> */
    public function subscriptions(int $organizationId): Collection
    {
        return OrganizationSubscription::query()
            ->where('organization_id', $organizationId)
            ->withCount(['holders as used' => fn ($query) => $query->where('status', MembershipStatus::Active->value)])
            ->where('ends_at', '>', now()->subDays(90))
            ->orderByDesc('ends_at')
            ->get();
    }

    /**
     * @param  array{kind: string, feature?: string, seats?: int, months?: int, covers_profile_fee?: bool, subscription_id?: int}  $order
     * @return array{items: list<array<string, mixed>>, total: float, subscription: ?OrganizationSubscription}
     */
    public function quote(int $organizationId, array $order): array
    {
        $subscription = null;

        if ($order['kind'] !== 'new') {
            $subscription = OrganizationSubscription::query()->where('organization_id', $organizationId)->find($order['subscription_id'] ?? 0);

            if ($subscription === null || ! $subscription->isRunning()) {
                throw ValidationException::withMessages(['subscription_id' => 'Pick a plan that is still running, or buy a new one.']);
            }
        }

        $quote = match ($order['kind']) {
            'new' => $this->pricing->quoteNew(Feature::from((string) $order['feature']), (int) $order['seats'], (int) $order['months'], (bool) ($order['covers_profile_fee'] ?? false)),
            'add' => $this->pricing->quoteAddSeats($subscription, (int) $order['seats']),
            'extend' => $this->pricing->quoteExtend($subscription, (int) $order['months']),
            default => throw ValidationException::withMessages(['kind' => 'Unknown order type.']),
        };

        return [...$quote, 'subscription' => $subscription];
    }

    /**
     * What an order costs and what it changes, once the organization is allowed to pay for it.
     *
     * @param  array{kind: string, feature?: string, seats?: int, months?: int, covers_profile_fee?: bool, subscription_id?: int}  $order
     * @return array{subscription_id: ?int, kind: string, items: list<array<string, mixed>>, meta: array<string, mixed>, total: float}
     */
    public function payable(OrgScope $scope, array $order): array
    {
        if (! $scope->organization->isActive()) {
            throw ValidationException::withMessages(['transaction_ref' => __('organizations::messages.not_approved')]);
        }

        if (OrganizationInvoice::query()->where('organization_id', $scope->organizationId())->where('status', InvoiceStatus::Pending->value)->exists()) {
            throw ValidationException::withMessages(['transaction_ref' => 'You already have a payment waiting for review.']);
        }

        $quote = $this->quote($scope->organizationId(), $order);

        return [
            'subscription_id' => $quote['subscription']?->id,
            'kind' => $order['kind'],
            'items' => $quote['items'],
            'meta' => [
                'feature' => $quote['subscription']?->feature->value ?? ($order['feature'] ?? null),
                'seats' => (int) ($order['seats'] ?? 0),
                'months' => (int) ($order['months'] ?? 0),
                'covers_profile_fee' => (bool) ($order['covers_profile_fee'] ?? false),
            ],
            'total' => $quote['total'],
        ];
    }

    /**
     * @param  array{kind: string, feature?: string, seats?: int, months?: int, covers_profile_fee?: bool, subscription_id?: int}  $order
     * @param  array{method: string, transaction_ref: string, sender_phone?: ?string, bank_name?: ?string, account_name?: ?string, account_no?: ?string}  $payment
     */
    public function submit(OrgScope $scope, array $order, array $payment): OrganizationInvoice
    {
        $details = $this->payable($scope, $order);

        return DB::transaction(function () use ($scope, $payment, $details): OrganizationInvoice {
            $invoice = $this->invoice([
                ...$details,
                'organization_id' => $scope->organizationId(),
                'submitted_by' => $scope->userId,
                'method' => $payment['method'],
                'transaction_ref' => $payment['transaction_ref'],
                'sender_phone' => $payment['sender_phone'] ?? null,
                'bank_name' => $payment['bank_name'] ?? null,
                'account_name' => $payment['account_name'] ?? null,
                'account_no' => $payment['account_no'] ?? null,
            ]);

            $this->activity->log($scope->organizationId(), $scope->userId, 'billing.submitted', $invoice, ['total' => $invoice->total]);

            return $invoice;
        });
    }

    /**
     * Record seats a payment gateway has confirmed and open them. The money can arrive days after the order, so seats
     * for a plan that has ended since then wait for the team, as does any other problem.
     *
     * @param  array{subscription_id: ?int, submitted_by: ?int, kind: string, items: list<array<string, mixed>>, meta: array<string, mixed>, total: float}  $details
     */
    public function recordOnline(int $organizationId, array $details, string $reference, ?string $problem): OrganizationInvoice
    {
        return DB::transaction(function () use ($organizationId, $details, $reference, $problem): OrganizationInvoice {
            if ($details['kind'] !== 'new') {
                $subscription = OrganizationSubscription::query()->whereKey($details['subscription_id'])->lockForUpdate()->first();
                $details['subscription_id'] = $subscription?->id;

                if ($subscription === null || ($details['kind'] === 'add' && ! $subscription->isRunning())) {
                    $problem ??= 'The plan these seats were bought for has ended. Agree with the organization what to do with this payment.';
                }
            }

            $invoice = $this->invoice([
                ...$details,
                'organization_id' => $organizationId,
                'status' => $problem === null ? InvoiceStatus::Paid : InvoiceStatus::Pending,
                'method' => 'eps',
                'transaction_ref' => $reference,
                'note' => $problem,
                'paid_at' => $problem === null ? now() : null,
            ]);

            if ($problem === null) {
                $this->apply($invoice);
            }

            $this->activity->log($organizationId, $details['submitted_by'], $problem === null ? 'billing.paid_online' : 'billing.submitted', $invoice, ['total' => $invoice->total]);
            DB::afterCommit(fn () => $this->directory->forgetOrganization($organizationId));

            return $invoice;
        });
    }

    /** @param  array<string, mixed>  $attributes */
    private function invoice(array $attributes): OrganizationInvoice
    {
        $invoice = OrganizationInvoice::query()->create([...$attributes, 'number' => 'TMP'.Str::random(18)]);
        $invoice->update(['number' => sprintf('ORG-%s-%05d', now()->format('Ym'), $invoice->id)]);

        return $invoice;
    }

    /** @return Collection<int, OrganizationInvoice> */
    public function history(int $organizationId, int $limit = 30): Collection
    {
        return OrganizationInvoice::query()->where('organization_id', $organizationId)->latest('id')->limit($limit)->get();
    }

    public function paginate(?string $status, int $page, int $perPage = 30): LengthAwarePaginator
    {
        return OrganizationInvoice::query()
            ->with('organization:id,name,type,phone')
            ->when(InvoiceStatus::tryFrom((string) $status), fn ($query, InvoiceStatus $value) => $query->where('status', $value->value))
            ->orderByRaw("status = 'pending' DESC")
            ->orderByDesc('id')
            ->paginate($perPage, ['*'], 'page', $page);
    }

    public function pendingCount(): int
    {
        return OrganizationInvoice::query()->where('status', InvoiceStatus::Pending->value)->count();
    }

    /**
     * Approve or reject. The invoice row is locked and must still be pending, so two approvals at once apply it once.
     */
    public function review(int $id, int $adminId, bool $approve, ?string $note): bool
    {
        $organizationId = null;

        $done = DB::transaction(function () use ($id, $adminId, $approve, $note, &$organizationId): bool {
            $invoice = OrganizationInvoice::query()->whereKey($id)->lockForUpdate()->firstOrFail();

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

            $organizationId = $invoice->organization_id;
            $this->activity->log($invoice->organization_id, $adminId, $approve ? 'billing.approved' : 'billing.rejected', $invoice);

            return true;
        });

        if ($done && $organizationId !== null) {
            $this->directory->forgetOrganization($organizationId);
        }

        return $done;
    }

    /**
     * Give a seat to a member doctor, move it, or free it (subscriptionId null).
     */
    public function assign(OrgScope $scope, int $membershipId, ?int $subscriptionId): OrganizationDoctor
    {
        $membership = DB::transaction(function () use ($scope, $membershipId, $subscriptionId): OrganizationDoctor {
            $membership = OrganizationDoctor::query()
                ->where('organization_id', $scope->organizationId())
                ->where('status', MembershipStatus::Active->value)
                ->lockForUpdate()
                ->findOrFail($membershipId);

            if ($subscriptionId !== null) {
                $subscription = OrganizationSubscription::query()->where('organization_id', $scope->organizationId())->lockForUpdate()->findOrFail($subscriptionId);

                if (! $subscription->isRunning()) {
                    throw ValidationException::withMessages(['subscription_id' => 'This plan has ended. Extend it first.']);
                }

                $used = OrganizationDoctor::query()->where('subscription_id', $subscription->id)->where('status', MembershipStatus::Active->value)->whereKeyNot($membership->id)->count();

                if ($used >= $subscription->seats) {
                    throw ValidationException::withMessages(['subscription_id' => 'Every seat in this plan is taken. Free one or buy more seats.']);
                }
            }

            $from = $membership->subscription_id;
            $membership->update(['subscription_id' => $subscriptionId]);
            $this->activity->log($scope->organizationId(), $scope->userId, $subscriptionId === null ? 'seat.freed' : 'seat.assigned', $membership, ['doctor_id' => $membership->doctor_id, 'from' => $from, 'to' => $subscriptionId]);

            return $membership;
        });

        $this->directory->forget($membership->doctor_id);

        if ($subscriptionId === null) {
            $this->doctorBilling->recheck($membership->doctor_id);
        } else {
            // Mirrors a doctor's own payment: a seat that includes appointments opens booking.
            Doctor::query()->whereKey($membership->doctor_id)->update(['accepts_appointments' => true]);
        }

        return $membership;
    }

    /**
     * Text owners and admins 7 days and 1 day before a plan ends. Meant for the nightly billing run.
     */
    public function sendExpiryReminders(): int
    {
        $sent = 0;

        foreach ([7, 1] as $days) {
            $date = now()->addDays($days);

            OrganizationSubscription::query()
                ->with('organization')
                ->whereBetween('ends_at', [$date->copy()->startOfDay(), $date->copy()->endOfDay()])
                ->whereHas('organization', fn ($query) => $query->where('status', OrganizationStatus::Active->value))
                ->each(function (OrganizationSubscription $subscription) use ($days, &$sent): void {
                    foreach ($this->billingContacts($subscription->organization) as $phone) {
                        $this->sms->queue($phone, SmsKind::Custom, sprintf(
                            'Docora: %d %s seats for %s end %s. Renew in your organization panel to keep your doctors active.',
                            $subscription->seats,
                            $subscription->feature->label(),
                            $subscription->organization->name,
                            $days === 1 ? 'tomorrow' : 'in 7 days',
                        ));
                        $sent++;
                    }
                });
        }

        return $sent;
    }

    /**
     * Closes booking for seat holders whose plan has run past grace and who have no other cover.
     */
    public function expireSeats(): int
    {
        $ended = OrganizationSubscription::query()->where('ends_at', '<', now()->subDays((int) config('billing.grace_days')))->pluck('id');

        $doctorIds = OrganizationDoctor::query()->whereIn('subscription_id', $ended)->pluck('doctor_id')->unique();

        $doctorIds->each(function ($doctorId): void {
            $this->directory->forget((int) $doctorId);
            $this->doctorBilling->recheck((int) $doctorId);
        });

        return $doctorIds->count();
    }

    private function apply(OrganizationInvoice $invoice): void
    {
        $meta = $invoice->meta;

        if ($invoice->kind === 'new') {
            $subscription = OrganizationSubscription::query()->create([
                'organization_id' => $invoice->organization_id,
                'feature' => $meta['feature'],
                'seats' => (int) $meta['seats'],
                'covers_profile_fee' => (bool) $meta['covers_profile_fee'],
                'starts_at' => now(),
                'ends_at' => now()->addMonths((int) $meta['months']),
            ]);
            $invoice->update(['subscription_id' => $subscription->id]);

            return;
        }

        $subscription = OrganizationSubscription::query()->whereKey($invoice->subscription_id)->lockForUpdate()->firstOrFail();

        if ($invoice->kind === 'add') {
            $subscription->update(['seats' => $subscription->seats + (int) $meta['seats']]);

            return;
        }

        $base = $subscription->ends_at->isFuture() ? $subscription->ends_at : now();
        $subscription->update(['ends_at' => $base->copy()->addMonths((int) $meta['months'])]);

        // Holders whose booking closed while the plan was lapsed get it back, as with a doctor's own renewal.
        Doctor::query()->whereIn('id', $subscription->holders()->where('status', MembershipStatus::Active->value)->select('doctor_id'))->update(['accepts_appointments' => true]);
    }

    /** @return list<string> */
    private function billingContacts(Organization $organization): array
    {
        return $organization->members()
            ->whereIn('role', [OrgRole::Owner->value, OrgRole::Admin->value])
            ->with('user:id,phone')
            ->get()
            ->map(fn ($member): ?string => $member->user?->phone)
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /** @return array<string, mixed> */
    public static function subscriptionRow(OrganizationSubscription $subscription): array
    {
        return [
            'id' => $subscription->id,
            'feature' => $subscription->feature->value,
            'label' => $subscription->feature->label(),
            'seats' => $subscription->seats,
            'used' => (int) ($subscription->getAttribute('used') ?? 0),
            'covers_profile_fee' => $subscription->covers_profile_fee,
            'starts_at' => $subscription->starts_at->toIso8601String(),
            'ends_at' => $subscription->ends_at->toIso8601String(),
            'running' => $subscription->isRunning(),
        ];
    }
}
