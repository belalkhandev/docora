@php
    $taka = fn (float $amount): string => 'Tk '.number_format($amount, 2);
    $paper = request()->query('paper') === 'a5' ? 'a5' : 'a4';
    $copies = request()->query('copies') === '2' ? ['Patient copy', 'Office copy'] : ['Patient copy'];
    $link = fn (array $query): string => route('org.bills.receipt', ['id' => $bill->id, 'paper' => $paper, ...$query]);
    $methods = $bill->payments->where('is_refund', false)->map(fn ($payment) => $payment->method->label())->unique()->implode(', ');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $bill->number() }} · {{ $letterhead['name'] }}</title>
    <style>
        @page { size: {{ strtoupper($paper) }}; margin: 0; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: "Segoe UI", Roboto, "Helvetica Neue", Arial, "Hind Siliguri", "Noto Sans Bengali", sans-serif; font-size: {{ $paper === 'a5' ? '10.5px' : '12px' }}; line-height: 1.45; color: #111827; background: #f1f5f9; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .tools { display: flex; flex-wrap: wrap; justify-content: center; gap: 8px; padding: 16px; font-size: 14px; }
        .tools button, .tools a { border: 1px solid #cbd5e1; border-radius: 6px; background: #fff; padding: 8px 16px; font: inherit; font-weight: 500; color: #334155; text-decoration: none; cursor: pointer; }
        .tools button { border-color: #0080f6; background: #0080f6; color: #fff; }
        .sheet { display: flex; flex-direction: column; width: {{ $paper === 'a5' ? '148mm' : '210mm' }}; max-width: 100%; min-height: {{ $paper === 'a5' ? '209mm' : '296mm' }}; margin: 0 auto 24px; padding: {{ $paper === 'a5' ? '9mm 10mm' : '14mm 16mm' }}; background: #fff; box-shadow: 0 1px 4px rgb(15 23 42 / .15); }
        .head { display: flex; align-items: center; justify-content: space-between; gap: 16px; }
        .brand { display: flex; align-items: center; gap: 12px; }
        .brand img { width: auto; height: 48px; object-fit: contain; }
        .brand h1 { font-size: 1.65em; line-height: 1.15; color: #0066d1; }
        .contact { text-align: right; }
        .bar { height: 5px; margin: 10px 0 0; background: linear-gradient(90deg, #dbeeff, #0066d1 65%); }
        .title { margin: 14px 0 10px; text-align: center; font-size: 1.25em; font-weight: 700; }
        .title span { font-weight: 500; color: #475569; }
        .box { display: flex; gap: 16px; border: 1px solid #bfe0ff; border-radius: 6px; background: #eff7ff; padding: 10px 14px; }
        .box > div { flex: 1; min-width: 0; }
        .box h2 { margin-bottom: 3px; font-size: .85em; font-weight: 600; color: #0066d1; }
        .box .name { font-size: 1.2em; font-weight: 700; }
        table { width: 100%; margin-top: 14px; border-collapse: collapse; }
        th { background: #0066d1; padding: 6px 10px; text-align: left; color: #fff; }
        td { border-bottom: 1px solid #e2e8f0; padding: 6px 10px; vertical-align: top; }
        tr { break-inside: avoid; }
        .num { width: 48px; }
        .right { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
        td small { display: block; font-size: .88em; color: #475569; }
        .bottom { display: flex; justify-content: space-between; gap: 24px; margin-top: 14px; break-inside: avoid; }
        .delivery { display: inline-block; margin-top: 3px; border: 1px solid #0066d1; border-radius: 6px; padding: 6px 12px; font-size: 1.1em; font-weight: 700; color: #0052a8; }
        .totals { width: 48%; min-width: 210px; }
        .totals p { display: flex; justify-content: space-between; gap: 12px; padding: 3px 10px; font-variant-numeric: tabular-nums; }
        .totals .strong { font-weight: 700; }
        .totals .due { margin-top: 3px; border-radius: 4px; background: #eff7ff; padding: 6px 10px; font-weight: 700; }
        .cancelled { margin-bottom: 10px; border: 2px solid #be123c; padding: 5px; text-align: center; font-weight: 700; color: #be123c; }
        .note { margin-top: 10px; color: #334155; }
        .foot { display: flex; align-items: flex-end; justify-content: space-between; gap: 24px; margin-top: auto; padding-top: 48px; }
        .sign { width: 190px; border-top: 1px solid #111827; padding-top: 3px; text-align: center; }
        .foot small { color: #475569; }
        @media print { body { background: #fff; } .tools { display: none; } .sheet { margin: 0; box-shadow: none; } .sheet + .sheet { break-before: page; } }
        @media (max-width: 640px) { .sheet { min-height: 0; padding: 20px 16px; } .head, .box, .bottom { flex-direction: column; align-items: stretch; } .contact { text-align: left; } .totals { width: 100%; } }
    </style>
</head>
<body>
    <div class="tools">
        <button type="button" onclick="window.print()">Print</button>
        <a href="{{ $link(['paper' => $paper === 'a5' ? 'a4' : 'a5']) }}">{{ $paper === 'a5' ? 'A4 paper' : 'A5 paper' }}</a>
        <a href="{{ $link(['copies' => count($copies) === 2 ? 1 : 2]) }}">{{ count($copies) === 2 ? 'Patient copy only' : 'Add office copy' }}</a>
        <a href="{{ $link(['paper' => '80mm']) }}">80 mm paper</a>
    </div>
    @foreach ($copies as $copy)
        <main class="sheet">
            <header>
                <div class="head">
                    <div class="brand">
                        @if ($letterhead['logo'])
                            <img src="{{ $letterhead['logo'] }}" alt="">
                        @endif
                        <div>
                            <h1>{{ $letterhead['name'] }}</h1>
                            <p>{{ $letterhead['subtitle'] }}</p>
                        </div>
                    </div>
                    <div class="contact">
                        @foreach (array_filter([$letterhead['address'], $letterhead['phone'], $letterhead['email']]) as $line)
                            <p>{{ $line }}</p>
                        @endforeach
                    </div>
                </div>
                <div class="bar"></div>
            </header>

            <p class="title">Billing invoice <span>({{ $copy }})</span></p>
            @if ($bill->cancelled_at)
                <p class="cancelled">CANCELLED BILL</p>
            @endif

            <section class="box">
                <div>
                    <h2>Patient details</h2>
                    <p class="name">{{ $bill->patient_name }}</p>
                    @foreach (array_filter(['Age' => $bill->patient_age, 'Sex' => ucfirst((string) $bill->patient_gender), 'Mobile' => $bill->patient_phone, 'Referred by' => $bill->doctor_name ?? $bill->referred_by]) as $label => $value)
                        <p>{{ $label }}: <b>{{ $value }}</b></p>
                    @endforeach
                </div>
                <div>
                    <h2>Invoice details</h2>
                    @foreach (array_filter(['Invoice no.' => $bill->number(), 'Temporary no.' => $bill->temporary_number, 'Date' => $bill->created_at->format('d M Y, g:i A'), 'Prepared by' => $bill->creator?->name]) as $label => $value)
                        <p>{{ $label }}: <b>{{ $value }}</b></p>
                    @endforeach
                </div>
            </section>

            <table>
                <thead>
                    <tr><th class="num">Sl.</th><th>Investigation</th><th class="right">Qty</th><th class="right">Charges</th></tr>
                </thead>
                <tbody>
                    @foreach ($bill->items->sortBy(fn ($item) => $item->kind === \App\Modules\Organizations\Enums\BillItemKind::Accessory)->values() as $index => $item)
                        <tr>
                            <td class="num">{{ $index + 1 }}</td>
                            <td>
                                {{ $item->name }}
                                @if ($item->kind === \App\Modules\Organizations\Enums\BillItemKind::Package)
                                    <small>{{ $item->labOrders->pluck('name')->implode(', ') }}</small>
                                @endif
                            </td>
                            <td class="right">{{ $item->quantity }}</td>
                            <td class="right">{{ $taka($item->amount) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <section class="bottom">
                <div>
                    @if ($bill->delivery_at)
                        <p>Report delivery</p>
                        <p class="delivery">{{ $bill->delivery_at->format('d M Y, g:i A') }}</p>
                    @endif
                    @if ($bill->note)
                        <p class="note">Note: {{ $bill->note }}</p>
                    @endif
                </div>
                <div class="totals">
                    <p><span>Total amount</span><span>{{ $taka($bill->subtotal) }}</span></p>
                    @if ($bill->discount > 0)
                        <p><span>Discount</span><span>{{ $taka($bill->discount) }}</span></p>
                    @endif
                    <p class="strong"><span>Payable amount</span><span>{{ $taka($bill->total) }}</span></p>
                    <p><span>Paid{{ $methods === '' ? '' : " by {$methods}" }}</span><span>{{ $taka($bill->paid) }}</span></p>
                    @if ($bill->refunded > 0)
                        <p><span>Refunded</span><span>{{ $taka($bill->refunded) }}</span></p>
                    @endif
                    <p class="due"><span>Due amount</span><span>{{ $taka($bill->due()) }}</span></p>
                </div>
            </section>

            <footer class="foot">
                <small>Reports can be seen at {{ parse_url(config('app.url'), PHP_URL_HOST) }}/patient with this mobile number.<br>Powered by Docora</small>
                <p class="sign">Authorized signature</p>
            </footer>
        </main>
    @endforeach
</body>
</html>
