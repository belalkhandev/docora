<?php

namespace App\Modules\Billing\Http\Controllers;

use App\Modules\Billing\Enums\Feature;
use App\Modules\Billing\Enums\OnlinePaymentStatus;
use App\Modules\Billing\Exceptions\PaymentGatewayException;
use App\Modules\Billing\Models\OnlinePayment;
use App\Modules\Billing\Services\DoctorPlanPayments;
use App\Modules\Billing\Services\OnlinePaymentService;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Doctors\Support\DoctorScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;

final class OnlinePaymentController extends Controller
{
    public function __construct(private readonly OnlinePaymentService $payments) {}

    public function store(Request $request, DoctorScope $scope, DoctorPlanPayments $plans): JsonResponse
    {
        abort_unless($this->payments->enabled(), 404);

        $data = $request->validate([
            'features' => ['sometimes', 'array'],
            'features.*' => [Rule::in(array_column(Feature::cases(), 'value'))],
            'months' => ['required', 'integer', 'between:1,'.config('billing.max_months')],
        ]);

        $doctor = Doctor::query()->findOrFail($scope->doctorId);

        return response()->json(['redirect_url' => $plans->start($doctor, array_values($data['features'] ?? []), (int) $data['months'])]);
    }

    /**
     * Where EPS sends the browser back. Open to anyone with the link because it only asks EPS for the truth; what the
     * link itself claims is never believed.
     */
    public function finish(string $reference, Request $request): RedirectResponse
    {
        $payment = OnlinePayment::query()->where('reference', $reference)->firstOrFail();

        try {
            $payment = $this->payments->refresh($payment);
        } catch (PaymentGatewayException $exception) {
            report($exception);
        }

        $notice = match (true) {
            $payment->status === OnlinePaymentStatus::Paid => 'paid',
            $payment->status === OnlinePaymentStatus::Review => 'review',
            strcasecmp((string) $request->query('Status'), 'Success') === 0 => 'checking',
            default => 'unpaid',
        };

        return redirect()->to($payment->purpose->handler()->returnUrl($payment))->with('payment_notice', $notice);
    }
}
