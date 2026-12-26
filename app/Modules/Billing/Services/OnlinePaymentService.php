<?php

namespace App\Modules\Billing\Services;

use App\Modules\Billing\Contracts\PaymentGateway;
use App\Modules\Billing\Data\GatewayStatus;
use App\Modules\Billing\Enums\OnlinePaymentPurpose;
use App\Modules\Billing\Enums\OnlinePaymentStatus;
use App\Modules\Billing\Exceptions\PaymentGatewayException;
use App\Modules\Billing\Models\OnlinePayment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

final readonly class OnlinePaymentService
{
    public function __construct(private PaymentGateway $gateway) {}

    public function enabled(): bool
    {
        return $this->gateway->enabled();
    }

    /**
     * No invoice is made until the money is confirmed, so an abandoned payment page never blocks another payment.
     *
     * @param  array{doctor_id?: int, organization_id?: int}  $payer
     * @param  list<array{label: string, amount: float|int}>  $items
     * @param  array{name: string, email: string, phone: string, address: string, city: string}  $customer
     * @param  array<string, mixed>  $meta
     */
    public function start(OnlinePaymentPurpose $purpose, array $payer, array $items, array $customer, array $meta = []): string
    {
        $payment = OnlinePayment::query()->create([
            ...$payer,
            'purpose' => $purpose,
            'reference' => now()->format('YmdHis').random_int(100000, 999999),
            'items' => $items,
            'meta' => $meta ?: null,
            'amount' => round(array_sum(array_column($items, 'amount')), 2),
        ]);

        try {
            return $this->gateway->start(
                $payment->reference,
                $payment->amount,
                'Docora: '.implode(', ', array_column($items, 'label')),
                $customer,
                route('payments.eps.return', $payment->reference),
            );
        } catch (PaymentGatewayException $exception) {
            report($exception);
            $payment->update(['status' => OnlinePaymentStatus::Expired]);

            throw ValidationException::withMessages(['method' => 'Online payment is not available right now. Please try again, or use another payment method.']);
        }
    }

    /**
     * Ask EPS what happened and settle the payment if the money arrived. Anything but success leaves it open: EPS
     * already answers "Cancel" for a customer who is still on the payment page.
     */
    public function refresh(OnlinePayment $payment): OnlinePayment
    {
        if ($payment->status !== OnlinePaymentStatus::Open) {
            return $payment;
        }

        $answer = $this->gateway->status($payment->reference);

        return DB::transaction(function () use ($payment, $answer): OnlinePayment {
            $locked = OnlinePayment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== OnlinePaymentStatus::Open) {
                return $locked;
            }

            $locked->fill(['checked_at' => now(), 'gateway_status' => mb_substr($answer->status, 0, 30), 'gateway_reference' => $answer->gatewayReference]);

            if ($answer->paid) {
                $this->settle($locked, $answer);
            }

            $locked->save();

            return $locked;
        });
    }

    /** Settle payments whose customer paid but never came back to the site. */
    public function checkOpen(): int
    {
        $settled = 0;

        OnlinePayment::query()
            ->where('status', OnlinePaymentStatus::Open->value)
            ->where('created_at', '<=', now()->subMinutes(2))
            ->where(fn ($query) => $query
                ->where('created_at', '>=', now()->subHours(2))
                ->orWhereNull('checked_at')
                ->orWhere('checked_at', '<=', now()->subHour()))
            ->orderByRaw('checked_at IS NOT NULL, checked_at')
            ->limit(50)
            ->get()
            ->each(function (OnlinePayment $payment) use (&$settled): void {
                try {
                    $payment = $this->refresh($payment);
                } catch (PaymentGatewayException $exception) {
                    // Moves it to the back of the line, so one bad payment cannot hold up the rest.
                    $payment->update(['checked_at' => now()]);
                    Log::warning('Could not check an EPS payment.', ['reference' => $payment->reference, 'error' => $exception->getMessage()]);

                    return;
                }

                if ($payment->status !== OnlinePaymentStatus::Open) {
                    $settled++;
                } elseif ($payment->created_at->lessThan(now()->subHours((int) config('billing.eps.check_hours')))) {
                    $payment->update(['status' => OnlinePaymentStatus::Expired]);
                }
            });

        return $settled;
    }

    private function settle(OnlinePayment $payment, GatewayStatus $answer): void
    {
        $reference = $answer->gatewayReference ?? $payment->reference;
        $matches = $answer->amount !== null && abs($answer->amount - $payment->amount) < 0.01;

        $problem = $matches ? null : sprintf('EPS reports %s taka paid, but the price is %s taka. Check this in the EPS dashboard.', $answer->amount ?? 'an unknown amount of', $payment->amount);

        $payment->fill([
            ...$payment->purpose->handler()->settle($payment, $reference, $problem),
            'status' => $matches ? OnlinePaymentStatus::Paid : OnlinePaymentStatus::Review,
        ]);
    }
}
