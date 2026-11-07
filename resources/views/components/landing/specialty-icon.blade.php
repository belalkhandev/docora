@props(['slug', 'index' => 0, 'size' => 'lg'])

@php
    $icons = [
        'cardiology' => 'heart-pulse', 'dermatology' => 'sparkles', 'pediatrics' => 'baby', 'orthopedics' => 'bone',
        'neurology' => 'brain', 'gynecology' => 'flower-2', 'ent' => 'ear', 'endocrinology' => 'droplet',
        'gastroenterology' => 'pill', 'ophthalmology' => 'eye', 'psychiatry' => 'smile',
    ];
    $tones = [
        'bg-brand-50 text-brand-700 group-hover:bg-brand-600 group-hover:text-white',
        'bg-emerald-50 text-emerald-700 group-hover:bg-emerald-600 group-hover:text-white',
        'bg-amber-50 text-amber-700 group-hover:bg-amber-600 group-hover:text-white',
        'bg-rose-50 text-rose-700 group-hover:bg-rose-600 group-hover:text-white',
    ];
    $box = $size === 'sm' ? 'h-9 w-9 rounded-lg' : 'h-[4.5rem] w-[4.5rem] rounded-2xl transition-all duration-300 group-hover:scale-105 group-hover:-rotate-3';
    $glyph = $size === 'sm' ? 'h-[18px] w-[18px]' : 'h-8 w-8';
@endphp

<span {{ $attributes->class(['flex shrink-0 items-center justify-center transition-colors', $box, $tones[$index % count($tones)]]) }}>
    <x-dynamic-component :component="'lucide-'.($icons[$slug] ?? 'stethoscope')" :class="$glyph" stroke-width="1.75" />
</span>
