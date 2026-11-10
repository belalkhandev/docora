<?php

declare(strict_types=1);

namespace App\Modules\Billing\Http\Controllers;

use App\Modules\Billing\Enums\Feature;
use App\Modules\Billing\Services\DoctorAccess;
use App\Modules\Billing\Services\DoctorBillingService;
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
    public function __construct(private readonly DoctorAccess $access, private readonly DoctorBillingService $billing) {}

    public function index(DoctorScope $scope): Response
    {
        $doctor = Doctor::query()->findOrFail($scope->doctorId);
        $pending = $this->access->pendingInvoice($doctor);

        return Inertia::render('Dashboard/Billing/Index', [
            'access' => $this->access->summary($doctor),
            'gaps' => array_values($this->access->gaps($doctor)),
            'prices' => $this->billing->prices(),
            'methods' => config('billing.methods'),
            'paymentNote' => (string) config('billing.payment_note'),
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
        ]);

        $this->billing->submit($doctor, array_values($data['features']), (int) $data['months'], $data['method'], trim($data['transaction_ref']));

        return back();
    }
}
