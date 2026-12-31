<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title }}</title>
    <style>
        @page { size: A4; margin: 0; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: "Segoe UI", Roboto, "Helvetica Neue", Arial, "Hind Siliguri", "Noto Sans Bengali", sans-serif; font-size: 12.5px; line-height: 1.45; color: #111827; background: #f1f5f9; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .tools { display: flex; justify-content: center; padding: 16px; }
        .tools button { border: 0; border-radius: 6px; background: #0080f6; padding: 9px 20px; font: inherit; font-size: 14px; font-weight: 500; color: #fff; cursor: pointer; }
        .report { width: 210mm; max-width: 100%; margin: 0 auto 24px; background: #fff; box-shadow: 0 1px 4px rgb(15 23 42 / .15); }
        .frame { width: 100%; border-collapse: collapse; }
        .frame > thead > tr > td, .frame > tfoot > tr > td, .frame > tbody > tr > td { padding: 0 16mm; }
        .pad-top { height: {{ $settings['top_space'] }}mm; }
        .pad-bottom { height: {{ $settings['bottom_space'] }}mm; }
        .head { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding-top: 11mm; }
        .brand { display: flex; align-items: center; gap: 12px; }
        .brand img { width: auto; height: 52px; object-fit: contain; }
        .brand h1 { font-size: 21px; line-height: 1.15; color: #0066d1; }
        .contact { text-align: right; font-size: 11.5px; }
        .bar { height: 5px; margin: 10px 0 12px; background: linear-gradient(90deg, #dbeeff, #0066d1 65%); }
        .about { display: grid; grid-template-columns: 1fr 1fr; gap: 2px 24px; border: 1px solid #bfe0ff; border-radius: 6px; background: #eff7ff; padding: 9px 14px; }
        .about div { display: flex; gap: 6px; }
        .about dt { flex: 0 0 88px; color: #475569; }
        .about dd { min-width: 0; font-weight: 600; }
        .title { margin: 16px 0 10px; text-align: center; }
        .title h2 { font-size: 16px; }
        .draft { margin-top: 12px; border: 2px solid #be123c; padding: 5px; text-align: center; font-weight: 700; color: #be123c; }
        .results { width: 100%; border-collapse: collapse; }
        .results th { border-top: 1.5px solid #0066d1; border-bottom: 1.5px solid #0066d1; padding: 6px 8px; text-align: left; }
        .results td { border-bottom: 1px solid #e2e8f0; padding: 5px 8px; vertical-align: top; }
        .results tr { break-inside: avoid; }
        .results .section td { border-bottom: 0; padding-top: 11px; font-weight: 700; color: #0052a8; }
        .results small { display: block; color: #475569; }
        .off { font-weight: 700; color: #be123c; }
        .text h3 { margin: 12px 0 3px; font-size: 13.5px; color: #0052a8; }
        .text p { white-space: pre-line; }
        .note { margin-top: 12px; white-space: pre-line; color: #334155; }
        .end { margin-top: 16px; text-align: center; color: #64748b; }
        .signs { display: flex; flex-wrap: wrap; justify-content: flex-end; gap: 24px; margin-top: 34px; break-inside: avoid; }
        .signs.many { justify-content: space-between; }
        .signs > div { display: flex; flex-direction: column; justify-content: flex-end; width: 58mm; text-align: center; }
        .signs img { max-width: 100%; height: 46px; margin: 0 auto; object-fit: contain; }
        .signs .line { margin-top: 4px; border-top: 1px solid #111827; padding-top: 4px; }
        .signs small { display: block; }
        .foot { padding: 8px 0 9mm; text-align: center; font-size: 11px; color: #475569; }
        @media print { body { background: #fff; } .tools { display: none; } .report { width: 100%; margin: 0; box-shadow: none; } .report + .report { break-before: page; } }
        @media (max-width: 640px) { .frame > thead > tr > td, .frame > tfoot > tr > td, .frame > tbody > tr > td { padding: 0 14px; } .head { flex-direction: column; align-items: flex-start; } .contact { text-align: left; } .about { grid-template-columns: 1fr; } .results th, .results td { padding: 6px 4px; } }
    </style>
</head>
<body>
    <div class="tools"><button type="button" onclick="window.print()">Print</button></div>
    @foreach ($pages as $page)
        <article class="report">
            <table class="frame">
                <thead>
                    <tr><td>
                        @if ($letterhead === null)
                            <div class="pad-top"></div>
                        @else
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
                        @endif
                    </td></tr>
                </thead>
                <tfoot>
                    <tr><td>
                        @if ($letterhead === null)
                            <div class="pad-bottom"></div>
                        @else
                            <p class="foot">{{ $settings['footer'] }}</p>
                        @endif
                    </td></tr>
                </tfoot>
                <tbody>
                    <tr><td>
                        <dl class="about">
                            @foreach ($page['about'] as $label => $value)
                                <div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
                            @endforeach
                        </dl>
                        @unless ($page['released'])
                            <p class="draft">DRAFT. NOT RELEASED YET.</p>
                        @endunless
                        <div class="title">
                            @if ($page['department'])
                                <p>{{ $page['department'] }}</p>
                            @endif
                            <h2>{{ $page['name'] }}</h2>
                            @if ($page['released'] && $page['corrected'])
                                <p>Corrected report. It replaces the one given before.</p>
                            @endif
                        </div>
                        @if ($page['sections'] !== [])
                            <table class="results">
                                <thead>
                                    <tr><th>Test</th><th>Result</th><th>Unit</th><th>Normal range</th></tr>
                                </thead>
                                <tbody>
                                    @foreach ($page['sections'] as $section => $results)
                                        @if ($section !== '')
                                            <tr class="section"><td colspan="4">{{ $section }}</td></tr>
                                        @endif
                                        @foreach ($results as $result)
                                            <tr>
                                                <td>
                                                    {{ $result['name'] }}
                                                    @if ($result['note'])
                                                        <small>{{ $result['note'] }}</small>
                                                    @endif
                                                </td>
                                                <td @class(['off' => in_array($result['flag'], ['low', 'high', 'abnormal'], true)])>
                                                    {{ $result['value'] }}{{ ['low' => ' (Low)', 'high' => ' (High)'][$result['flag']] ?? '' }}
                                                </td>
                                                <td>{{ $result['unit'] }}</td>
                                                <td>{{ $result['reference'] }}</td>
                                            </tr>
                                        @endforeach
                                    @endforeach
                                </tbody>
                            </table>
                        @endif
                        <div class="text">
                            @if ($page['findings'])
                                <h3>Findings</h3>
                                <p>{{ $page['findings'] }}</p>
                            @endif
                            @if ($page['impression'])
                                <h3>Impression</h3>
                                <p>{{ $page['impression'] }}</p>
                            @endif
                        </div>
                        @foreach ($page['notes'] as $note)
                            <p class="note">{{ $note }}</p>
                        @endforeach
                        <p class="end">End of report</p>
                        @if ($page['signatories'] !== [])
                            <div @class(['signs', 'many' => count($page['signatories']) > 1])>
                                @foreach ($page['signatories'] as $signatory)
                                    <div>
                                        @if ($signatory['image'])
                                            <img src="{{ $signatory['image'] }}" alt="">
                                        @endif
                                        <p class="line"><b>{{ $signatory['name'] }}</b></p>
                                        <small>{{ $signatory['qualification'] }}</small>
                                        <small>{{ $signatory['designation'] }}</small>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </td></tr>
                </tbody>
            </table>
        </article>
    @endforeach
</body>
</html>
