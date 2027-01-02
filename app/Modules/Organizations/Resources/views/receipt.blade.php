@php
    $taka = fn (float $amount): string => number_format($amount, fmod($amount, 1.0) === 0.0 ? 0 : 2);
    $lines = array_filter([
        ['Subtotal', $bill->subtotal, $bill->discount > 0],
        ['Discount', -$bill->discount, $bill->discount > 0],
        ['Total', $bill->total, true],
        ['Paid', $bill->paid, true],
        ['Refunded', $bill->refunded, $bill->refunded > 0],
        ['Due', $bill->due(), true],
    ], fn (array $line): bool => $line[2]);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $bill->number() }} · {{ $letterhead['name'] }}</title>
    @vite(['resources/css/app.css'])
    <style id="paper">@page { size: {{ $narrow ? '80mm 200mm' : 'A5' }}; margin: {{ $narrow ? '3mm' : '10mm' }}; }</style>
    <style>
        .receipt { width: {{ $narrow ? '74mm' : '128mm' }}; font-size: {{ $narrow ? '11px' : '12.5px' }}; line-height: 1.45; }
        @media print { .receipt { {{ $narrow ? '' : 'width: 100%;' }} padding: 0; } .no-print { display: none; } body { background: #fff; } }
    </style>
</head>
<body class="bg-slate-100 text-black">
    <div class="no-print flex justify-center gap-2 p-4 text-sm">
        <button type="button" onclick="window.print()" class="rounded-lg bg-brand-600 px-4 py-2 font-medium text-white">Print</button>
        <a href="{{ route('org.bills.receipt', ['id' => $bill->id, 'paper' => $narrow ? 'a5' : '80mm']) }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 font-medium text-slate-700">{{ $narrow ? 'A5 paper' : '80 mm paper' }}</a>
    </div>
    <main class="receipt rx-print mx-auto bg-white p-4 shadow">
        <header class="border-b border-black pb-2 text-center">
            @if ($letterhead['logo'])
                <img src="{{ $letterhead['logo'] }}" alt="" class="mx-auto mb-1 {{ $narrow ? 'h-9' : 'h-12' }} w-auto object-contain">
            @endif
            <p class="{{ $narrow ? 'text-base' : 'text-xl' }} font-bold leading-tight">{{ $letterhead['name'] }}</p>
            @foreach (array_filter([$letterhead['subtitle'], $letterhead['address'], $letterhead['phone']]) as $line)
                <p>{{ $line }}</p>
            @endforeach
        </header>

        <p class="py-2 text-center font-bold">{{ $bill->cancelled_at ? 'CANCELLED BILL' : 'MONEY RECEIPT' }}</p>

        <dl class="{{ $narrow ? '' : 'grid grid-cols-2 gap-x-6' }}">
            @foreach (array_filter([
                'Bill no.' => $bill->number(),
                'Temporary no.' => $bill->temporary_number,
                'Date' => $bill->created_at->format('d M Y, g:i A'),
                'Patient' => $bill->patient_name,
                'Phone' => $bill->patient_phone,
                'Age' => implode(', ', array_filter([$bill->patient_age, ucfirst((string) $bill->patient_gender)])),
                'Doctor' => $bill->doctor_name,
                'Referred by' => $bill->referred_by,
                'Report' => $bill->delivery_at?->format('d M Y, g:i A'),
            ]) as $label => $value)
                <div class="flex gap-1.5"><dt class="shrink-0">{{ $label }}:</dt><dd class="font-semibold">{{ $value }}</dd></div>
            @endforeach
        </dl>

        <table class="mt-2 w-full border-collapse">
            <thead>
                <tr class="border-y border-black text-left">
                    <th class="py-1 pr-2">Item</th>
                    <th class="px-1 py-1 text-right">Qty</th>
                    <th class="py-1 pl-2 text-right">Taka</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($bill->items as $item)
                    <tr class="align-top">
                        <td class="py-0.5 pr-2">
                            {{ $item->name }}
                            @if ($item->kind === \App\Modules\Organizations\Enums\BillItemKind::Package)
                                <span class="block">({{ $item->labOrders->pluck('name')->implode(', ') }})</span>
                            @endif
                        </td>
                        <td class="px-1 py-0.5 text-right tabular-nums">{{ $item->quantity }}</td>
                        <td class="py-0.5 pl-2 text-right tabular-nums">{{ $taka($item->amount) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot class="border-t border-black">
                @foreach ($lines as [$label, $amount])
                    <tr class="{{ in_array($label, ['Total', 'Due'], true) ? 'font-bold' : '' }}">
                        <td colspan="2" class="py-0.5 pr-2 text-right">{{ $label }}</td>
                        <td class="py-0.5 pl-2 text-right tabular-nums">{{ $taka($amount) }}</td>
                    </tr>
                @endforeach
            </tfoot>
        </table>

        @if ($bill->payments->isNotEmpty())
            <div class="mt-2 border-t border-dashed border-black pt-1">
                @foreach ($bill->payments as $payment)
                    <p class="flex justify-between gap-2">
                        <span>{{ $payment->is_refund ? 'Refund' : 'Payment' }}, {{ $payment->method->label() }}{{ $payment->reference ? " {$payment->reference}" : '' }}, {{ $payment->created_at->format('d M Y') }}</span>
                        <span class="tabular-nums">{{ $taka($payment->amount) }}</span>
                    </p>
                @endforeach
            </div>
        @endif

        <footer class="mt-3 flex justify-between gap-2 border-t border-black pt-1">
            <span>Prepared by {{ $bill->creator?->name ?? 'staff' }}</span>
            <span>Powered by Docora</span>
        </footer>
    </main>
    @if ($narrow)
        <script>
            // Paper on a roll has no fixed length, and browsers need one: make the page as long as the receipt.
            window.addEventListener('load', () => {
                const length = Math.ceil(document.querySelector('.receipt').offsetHeight * 25.4 / 96) + 8;
                document.getElementById('paper').textContent = `@page { size: 80mm ${Math.max(length, 81)}mm; margin: 3mm; }`;
            });
        </script>
    @endif
</body>
</html>
