<?php

declare(strict_types=1);

namespace App\Modules\Admin\Http\Controllers;

use App\Modules\Organizations\Models\OrganizationInvoice;
use App\Modules\Organizations\Services\OrgBillingService;
use App\Support\Http\Paginate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class OrgInvoiceController extends Controller
{
    public function __construct(private readonly OrgBillingService $billing) {}

    public function index(Request $request): Response
    {
        $status = $request->query('status');

        $page = $this->billing->paginate(is_string($status) ? $status : null, max(1, (int) $request->query('page', 1)));
        $page->through(fn (OrganizationInvoice $invoice): array => [
            'id' => $invoice->id,
            'number' => $invoice->number,
            'kind' => $invoice->kind,
            'created_at' => $invoice->created_at?->toIso8601String(),
            'organization_id' => $invoice->organization_id,
            'organization_name' => $invoice->organization?->name,
            'organization_type' => $invoice->organization?->type->label(),
            'phone' => $invoice->organization?->phone,
            'items' => $invoice->items,
            'total' => $invoice->total,
            'method' => $invoice->method,
            'transaction_ref' => $invoice->transaction_ref,
            'sender_phone' => $invoice->sender_phone,
            'bank_name' => $invoice->bank_name,
            'account_name' => $invoice->account_name,
            'account_no' => $invoice->account_no,
            'status' => $invoice->status->value,
            'note' => $invoice->note,
            'reviewed_at' => $invoice->reviewed_at?->toIso8601String(),
        ]);

        return Inertia::render('Admin/OrgInvoices/Index', [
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
            $data['action'] === 'approve' => 'Payment approved. The seats are active.',
            default => 'Payment rejected.',
        });
    }
}
