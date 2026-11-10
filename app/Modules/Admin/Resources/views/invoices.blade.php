@php
    $tones = ['pending' => 'text-amber-700', 'paid' => 'text-emerald-700', 'rejected' => 'text-red-700'];
@endphp

<x-admin.layout title="Doctor invoices">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="font-display text-2xl font-bold text-slate-900">Doctor invoices</h1>
            <p class="mt-1 text-sm text-slate-500">Check the transaction, approve the payment, then open the doctor to verify the BMDC details and publish.</p>
        </div>
        <form method="GET" class="flex flex-wrap gap-2">
            <x-form.dropdown name="status" :value="$status" :options="['pending' => 'Pending', 'paid' => 'Paid', 'rejected' => 'Rejected']" placeholder="All invoices" clearable class="w-48" />
            <button class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-medium text-white hover:bg-brand-700">Filter</button>
        </form>
    </div>

    <div class="mt-4 overflow-x-auto rounded-2xl border border-slate-200 bg-white">
        <table class="w-full min-w-[860px] text-left text-sm">
            <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-4 py-3">Invoice</th><th class="px-4 py-3">Doctor</th><th class="px-4 py-3">Items</th><th class="px-4 py-3 text-right">Total</th><th class="px-4 py-3">Payment</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Review</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($invoices as $invoice)
                    <tr class="align-top">
                        <td class="whitespace-nowrap px-4 py-3 font-medium">{{ $invoice->number }}<div class="text-xs font-normal text-slate-500">{{ $invoice->created_at->format('d M Y H:i') }} · {{ ucfirst($invoice->kind) }}</div></td>
                        <td class="px-4 py-3 font-medium"><a href="{{ route('admin.doctors.edit', $invoice->doctor_id) }}" class="text-brand-700 hover:underline">{{ $invoice->doctor?->fullName() }}</a><div class="text-xs font-normal text-slate-500">BMDC {{ $invoice->doctor?->registration_number ?: '—' }} · {{ $invoice->doctor?->phone }} · {{ ucfirst((string) $invoice->doctor?->status?->value) }}</div></td>
                        <td class="px-4 py-3 text-slate-700">@foreach ($invoice->items as $item)<div>{{ $item['label'] }}@if ($item['months']) × {{ $item['months'] }} mo @endif</div>@endforeach</td>
                        <td class="px-4 py-3 text-right font-semibold tabular-nums">{{ number_format($invoice->total, 2) }}</td>
                        <td class="px-4 py-3">{{ ucfirst($invoice->method) }}<div class="font-mono text-xs text-slate-600">{{ $invoice->transaction_ref }}</div></td>
                        <td class="px-4 py-3"><span class="font-semibold {{ $tones[$invoice->status->value] ?? 'text-slate-600' }}">{{ ucfirst($invoice->status->value) }}</span>@if ($invoice->note)<div class="text-xs text-slate-500">{{ $invoice->note }}</div>@endif</td>
                        <td class="px-4 py-3">
                            @if ($invoice->status->value === 'pending')
                                <form method="POST" action="{{ route('admin.invoices.review', $invoice->id) }}" class="flex flex-wrap items-center gap-2">
                                    @csrf @method('PATCH')
                                    <input type="text" name="note" maxlength="255" placeholder="Note (optional)" aria-label="Review note" class="h-8 w-36 rounded-md border border-slate-200 px-2 text-xs">
                                    <button name="action" value="approve" class="rounded-lg border border-emerald-200 px-3 py-1 text-xs font-medium text-emerald-700 hover:bg-emerald-50">Approve</button>
                                    <button name="action" value="reject" class="rounded-lg border border-red-200 px-3 py-1 text-xs font-medium text-red-700 hover:bg-red-50">Reject</button>
                                </form>
                            @else
                                <span class="text-xs text-slate-500">{{ $invoice->reviewed_at?->format('d M Y H:i') }}</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-8 text-center text-slate-500">No invoices.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $invoices->links() }}</div>
</x-admin.layout>
