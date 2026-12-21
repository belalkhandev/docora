<?php

declare(strict_types=1);

namespace App\Modules\Admin\Http\Controllers;

use App\Modules\Appointments\Services\BookingGuard;
use App\Modules\Doctors\Models\Doctor;
use App\Modules\Organizations\Enums\OrgCapability;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Sms\Models\SmsPurchase;
use App\Modules\Sms\Models\SmsWallet;
use App\Modules\Sms\Services\SmsPurchaseService;
use App\Modules\Sms\Services\SmsRates;
use App\Modules\Sms\Support\SmsOwner;
use App\Support\Http\Paginate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class SmsBillingController extends Controller
{
    public function __construct(private readonly SmsRates $rates, private readonly SmsPurchaseService $purchases, private readonly BookingGuard $bookingGuard) {}

    public function settings(): Response
    {
        return Inertia::render('Admin/Sms/Settings', ['values' => [...$this->rates->all(), 'booking_otp_required' => $this->bookingGuard->otpRequired()]]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'rate_non_masking' => ['required', 'numeric', 'min:0', 'max:100'],
            'rate_masking' => ['required', 'numeric', 'min:0', 'max:100'],
            'min_purchase' => ['required', 'integer', 'min:1', 'max:100000'],
            'payment_note' => ['nullable', 'string', 'max:1000'],
            'booking_otp_required' => ['sometimes', 'boolean'],
        ]);

        if (array_key_exists('booking_otp_required', $data)) {
            $this->bookingGuard->setOtpRequired((bool) $data['booking_otp_required']);
        }

        $this->rates->update([
            'rate_non_masking' => round((float) $data['rate_non_masking'], 2),
            'rate_masking' => round((float) $data['rate_masking'], 2),
            'min_purchase' => (int) $data['min_purchase'],
            'payment_note' => (string) ($data['payment_note'] ?? ''),
        ]);

        return back()->with('status', 'SMS settings saved.');
    }

    public function purchases(Request $request): Response
    {
        $status = $request->query('status');
        $page = $this->purchases->paginate(is_string($status) ? $status : null, max(1, (int) $request->query('page', 1)));
        $page->through($this->row(...));

        return Inertia::render('Admin/Sms/Purchases', [
            'purchases' => Paginate::props($page),
            'balances' => [
                'doctors' => SmsWallet::query()->whereNotNull('doctor_id')->pluck('balance', 'doctor_id')->map(fn ($balance): float => (float) $balance)->all(),
                'organizations' => SmsWallet::query()->whereNotNull('organization_id')->pluck('balance', 'organization_id')->map(fn ($balance): float => (float) $balance)->all(),
            ],
            'filters' => ['status' => is_string($status) ? $status : null],
            'doctors' => Doctor::query()->orderBy('first_name')->get(['id', 'title', 'first_name', 'last_name'])
                ->map(fn (Doctor $doctor): array => ['id' => $doctor->id, 'name' => $doctor->fullName()])->all(),
            'organizations' => Organization::query()->orderBy('name')->get(['id', 'name', 'type'])->filter(fn (Organization $organization): bool => $organization->type->can(OrgCapability::Sms))
                ->map(fn (Organization $organization): array => ['id' => $organization->id, 'name' => $organization->name])->values()->all(),
        ]);
    }

    public function review(int $id, Request $request): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['approve', 'reject'])],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $done = $this->purchases->review($id, (int) $request->user()->id, $data['action'] === 'approve', $data['note'] ?? null);

        return back()->with('status', match (true) {
            ! $done => 'This request was already reviewed.',
            $data['action'] === 'approve' => 'Purchase approved and balance added.',
            default => 'Purchase rejected.',
        });
    }

    public function credit(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'doctor_id' => ['required_without:organization_id', 'prohibits:organization_id', 'integer', 'exists:doctors,id'],
            'organization_id' => ['required_without:doctor_id', 'integer', 'exists:organizations,id'],
            'amount' => ['required', 'numeric', 'not_in:0', 'min:-1000000', 'max:1000000'],
            'note' => ['required', 'string', 'max:255'],
        ]);

        $balance = $this->purchases->adjust(isset($data['organization_id']) ? SmsOwner::organization((int) $data['organization_id']) : SmsOwner::doctor((int) $data['doctor_id']), (float) $data['amount'], $data['note']);

        return back()->with('status', 'Balance adjusted. New balance: BDT '.number_format($balance, 2).'.');
    }

    /** @return array<string, mixed> */
    private function row(SmsPurchase $purchase): array
    {
        return [
            'id' => $purchase->id,
            'created_at' => $purchase->created_at->toIso8601String(),
            'owner_name' => $purchase->organization->name ?? $purchase->doctor?->fullName(),
            'phone' => $purchase->organization->phone ?? $purchase->doctor?->phone,
            'doctor_id' => $purchase->doctor_id,
            'organization_id' => $purchase->organization_id,
            'amount' => (float) $purchase->amount,
            'method' => $purchase->method,
            'transaction_ref' => $purchase->transaction_ref,
            'status' => $purchase->status,
            'note' => $purchase->note,
            'reviewed_at' => $purchase->reviewed_at?->toIso8601String(),
        ];
    }
}
