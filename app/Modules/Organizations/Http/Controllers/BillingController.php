<?php

namespace App\Modules\Organizations\Http\Controllers;

use App\Modules\Billing\Enums\Feature;
use App\Modules\Billing\Services\OnlinePaymentService;
use App\Modules\Organizations\Enums\OrgPermission;
use App\Modules\Organizations\Models\OrganizationInvoice;
use App\Modules\Organizations\Models\OrganizationSubscription;
use App\Modules\Organizations\Services\OrgBillingService;
use App\Modules\Organizations\Services\OrgPricingService;
use App\Modules\Organizations\Services\OrgSeatPayments;
use App\Modules\Organizations\Support\OrgScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class BillingController extends Controller
{
    public function __construct(private readonly OrgBillingService $billing, private readonly OrgPricingService $pricing, private readonly OnlinePaymentService $online) {}

    public function index(OrgScope $scope): Response
    {
        return Inertia::render('Org/Billing/Index', [
            'subscriptions' => $this->billing->subscriptions($scope->organizationId())->map(fn (OrganizationSubscription $subscription): array => self::subscription($subscription))->values()->all(),
            'invoices' => $this->billing->history($scope->organizationId())->map(fn (OrganizationInvoice $invoice): array => [
                'id' => $invoice->id,
                'number' => $invoice->number,
                'kind' => $invoice->kind,
                'status' => $invoice->status->value,
                'total' => $invoice->total,
                'items' => $invoice->items,
                'method' => $invoice->method,
                'reference' => $invoice->transaction_ref,
                'note' => $invoice->note,
                'created_at' => $invoice->created_at?->toIso8601String(),
            ])->values()->all(),
            'tiers' => $this->pricing->tiers(),
            'methods' => $this->methods(),
            'accounts' => config('billing.accounts'),
            'paymentNotice' => session('payment_notice'),
            'maxMonths' => (int) config('billing.max_months'),
            'canPay' => $scope->can(OrgPermission::BillingManage) && $scope->organization->isActive(),
        ]);
    }

    public function quote(Request $request, OrgScope $scope): JsonResponse
    {
        $quote = $this->billing->quote($scope->organizationId(), $this->order($request));

        return response()->json(['data' => ['items' => $quote['items'], 'total' => $quote['total']]]);
    }

    public function store(Request $request, OrgScope $scope): RedirectResponse
    {
        $order = $this->order($request);
        $payment = $request->validate([
            'method' => ['required', Rule::in(config('billing.methods'))],
            'transaction_ref' => ['required', 'string', 'min:4', 'max:60'],
            'sender_phone' => ['nullable', 'string', 'max:20'],
            'bank_name' => ['exclude_unless:method,bank', 'required', 'string', 'max:80'],
            'account_name' => ['exclude_unless:method,bank', 'required', 'string', 'max:120'],
            'account_no' => ['exclude_unless:method,bank', 'required', 'string', 'max:40'],
        ]);

        $this->billing->submit($scope, $order, [...$payment, 'transaction_ref' => trim($payment['transaction_ref'])]);

        return back()->with('success', 'Payment submitted. Docora will check it and activate your seats.');
    }

    /** Send the browser to the EPS payment page. */
    public function online(Request $request, OrgScope $scope, OrgSeatPayments $seats): JsonResponse
    {
        abort_unless($this->online->enabled(), 404);

        return response()->json(['redirect_url' => $seats->start($scope, $this->order($request))]);
    }

    /**
     * EPS when it is set up, then the accounts that have a real number to send money to.
     *
     * @return list<string>
     */
    private function methods(): array
    {
        $manual = array_filter(config('billing.methods'), function (string $method): bool {
            $account = (string) config("billing.accounts.{$method}");

            return $account !== '' && ! str_contains($account, 'XXXX');
        });

        return [...($this->online->enabled() ? ['eps'] : []), ...array_values($manual)];
    }

    /** @return array{kind: string, feature?: string, seats?: int, months?: int, covers_profile_fee?: bool, subscription_id?: int} */
    private function order(Request $request): array
    {
        $max = (int) config('billing.max_months');

        return $request->validate([
            'kind' => ['required', Rule::in(['new', 'add', 'extend'])],
            'feature' => ['exclude_unless:kind,new', 'required', Rule::enum(Feature::class)],
            'covers_profile_fee' => ['exclude_unless:kind,new', 'boolean'],
            'seats' => ['exclude_if:kind,extend', 'required', 'integer', 'min:1', 'max:1000'],
            'months' => ['exclude_if:kind,add', 'required', 'integer', 'min:1', "max:{$max}"],
            'subscription_id' => ['exclude_if:kind,new', 'required', 'integer'],
        ]);
    }

    /** @return array<string, mixed> */
    public static function subscription(OrganizationSubscription $subscription): array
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
