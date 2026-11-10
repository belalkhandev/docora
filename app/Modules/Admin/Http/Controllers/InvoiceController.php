<?php

declare(strict_types=1);

namespace App\Modules\Admin\Http\Controllers;

use App\Modules\Billing\Services\DoctorBillingService;
use App\Modules\Seo\Services\SeoBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

final class InvoiceController extends Controller
{
    public function __construct(private readonly DoctorBillingService $billing) {}

    public function index(Request $request, SeoBuilder $seo): View
    {
        $seo->title('Doctor invoices')->noindex();

        $status = $request->query('status');

        return view('admin::invoices', [
            'invoices' => $this->billing->paginate(is_string($status) ? $status : null, max(1, (int) $request->query('page', 1)))->withQueryString(),
            'status' => is_string($status) ? $status : '',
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
}
