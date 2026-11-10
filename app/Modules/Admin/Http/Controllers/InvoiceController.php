<?php

declare(strict_types=1);

namespace App\Modules\Admin\Http\Controllers;

use App\Modules\Billing\Models\DoctorInvoice;
use App\Modules\Billing\Services\DoctorBillingService;
use App\Support\Http\Paginate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class InvoiceController extends Controller
{
    public function __construct(private readonly DoctorBillingService $billing) {}

    public function index(Request $request): Response
    {
        $status = $request->query('status');

        $page = $this->billing->paginate(is_string($status) ? $status : null, max(1, (int) $request->query('page', 1)));
        $page->through($this->row(...));

        return Inertia::render('Admin/Invoices/Index', [
            'invoices' => Paginate::props($page),
            'filters' => ['status' => is_string($status) ? $status : null],
        ]);
    }

    public function review(int $id, Request $request): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['approve', 'reject'])],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $done = $this->billing->review($id, (int) $request->user()->id, $data['action'] === 'approve', $data['note'] ?? null);

        return back()->with('status', match (true) {
            ! $done => 'This invoice was already reviewed.',
            $data['action'] === 'approve' => 'Payment approved. Review the doctor profile and publish it when it is ready.',
            default => 'Payment rejected.',
        });
    }

    /** @return array<string, mixed> */
    private function row(DoctorInvoice $invoice): array
    {
        return [
            'id' => $invoice->id,
            'number' => $invoice->number,
            'kind' => $invoice->kind,
            'created_at' => $invoice->created_at->toIso8601String(),
            'doctor_id' => $invoice->doctor_id,
            'doctor_name' => $invoice->doctor?->fullName(),
            'registration_number' => $invoice->doctor?->registration_number,
            'phone' => $invoice->doctor?->phone,
            'doctor_status' => $invoice->doctor?->status?->value,
            'items' => $invoice->items,
            'total' => (float) $invoice->total,
            'method' => $invoice->method,
            'transaction_ref' => $invoice->transaction_ref,
            'status' => $invoice->status->value,
            'note' => $invoice->note,
            'reviewed_at' => $invoice->reviewed_at?->toIso8601String(),
        ];
    }
}
