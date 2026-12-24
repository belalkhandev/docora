<?php

namespace App\Modules\Billing\Http\Controllers;

use App\Modules\Billing\Enums\Feature;
use App\Modules\Billing\Services\DoctorAccess;
use App\Modules\Billing\Services\DoctorBillingService;
use App\Modules\Billing\Services\FreeTrialService;
use App\Modules\Billing\Services\OnlinePaymentService;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Doctors\Support\DoctorScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class BillingController extends Controller
{
    public function __construct(private readonly DoctorAccess $access, private readonly DoctorBillingService $billing, private readonly FreeTrialService $trials, private readonly OnlinePaymentService $online) {}

    public function index(DoctorScope $scope): Response
    {
        $doctor = Doctor::query()->findOrFail($scope->doctorId);
        $pending = $this->access->pendingInvoice($doctor);

        return Inertia::render('Dashboard/Billing/Index', [
            'access' => $this->access->summary($doctor),
            'gaps' => array_values($this->access->gaps($doctor)),
            'prices' => $this->billing->prices(),
            'methods' => [...($this->online->enabled() ? ['eps'] : []), ...config('billing.methods')],
            'accounts' => config('billing.accounts'),
            'window' => ['renewal' => (int) config('billing.renewal_window_days'), 'grace' => (int) config('billing.grace_days')],
            'paymentNotice' => session('payment_notice'),
            'pendingInvoice' => $pending?->id,
            'invoices' => $this->billing->history($doctor->id),
        ]);
    }

    public function store(Request $request, DoctorScope $scope): RedirectResponse
    {
        $doctor = Doctor::query()->findOrFail($scope->doctorId);

        $data = $request->validate([
            'features' => ['present', 'array'],
            'features.*' => [Rule::in(array_column(Feature::cases(), 'value'))],
            'months' => ['required', 'integer', 'between:1,'.config('billing.max_months')],
            'method' => ['required', Rule::in(config('billing.methods'))],
            'transaction_ref' => ['required', 'string', 'min:4', 'max:60'],
            'sender_phone' => ['nullable', 'string', 'max:20'],
            'bank_name' => ['exclude_unless:method,bank', 'required', 'string', 'max:100'],
            'account_name' => ['exclude_unless:method,bank', 'required', 'string', 'max:100'],
            'account_no' => ['exclude_unless:method,bank', 'required', 'string', 'max:60'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
        ]);

        $this->billing->submit(
            $doctor,
            array_values($data['features']),
            (int) $data['months'],
            $data['method'],
            trim($data['transaction_ref']),
            [
                'sender_phone' => $data['method'] === 'bank' ? null : ($data['sender_phone'] ?? null),
                'bank_name' => $data['bank_name'] ?? null,
                'account_name' => $data['account_name'] ?? null,
                'account_no' => $data['account_no'] ?? null,
            ],
            $request->file('attachment'),
        );

        return back();
    }

    public function startTrial(DoctorScope $scope): RedirectResponse
    {
        $this->trials->request($scope->doctorId);

        return back();
    }
}
