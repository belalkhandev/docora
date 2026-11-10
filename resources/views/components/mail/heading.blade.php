@props(['pill' => null, 'tone' => 'brand', 'title', 'intro'])
@php
    $tones = [
        'brand' => ['#dbeeff', '#0a3a6e'],
        'success' => ['#dcfce7', '#166534'],
        'warning' => ['#fef3c7', '#92400e'],
        'danger' => ['#fee2e2', '#991b1b'],
    ];
    [$background, $color] = $tones[$tone] ?? $tones['brand'];
@endphp
@if ($pill)
<span style="display:inline-block;padding:5px 11px;border-radius:999px;background:{{ $background }};color:{{ $color }};font-size:12px;font-weight:700;letter-spacing:0.04em;text-transform:uppercase">{{ $pill }}</span>
@endif
<h1 style="margin:{{ $pill ? '10px' : '0' }} 0 0;font-size:26px;line-height:1.25;font-weight:800;letter-spacing:-0.01em;color:#0f172a">{{ $title }}</h1>
<p style="margin:10px 0 0;font-size:15px;line-height:1.6;color:#475569">{{ $intro }}</p>
