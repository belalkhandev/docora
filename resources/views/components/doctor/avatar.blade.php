@props(['src' => null, 'initials' => '', 'alt' => '', 'size' => 'sm'])

@php
    $sizes = ['sm' => ['h-9 w-9 text-sm', 36], 'md' => ['h-12 w-12 text-base', 48], 'lg' => ['h-16 w-16 text-xl', 64], 'xl2' => ['h-20 w-20 text-2xl', 80], 'xl' => ['h-28 w-28 text-4xl', 112]];
    [$sizeClass, $pixels] = $sizes[$size];
@endphp

@if ($src)
    <img src="{{ $src }}" alt="{{ $alt }}" width="{{ $pixels }}" height="{{ $pixels }}" loading="lazy" decoding="async" referrerpolicy="no-referrer" {{ $attributes->class(['shrink-0 rounded-md object-cover', $sizeClass]) }}>
@else
    <span aria-hidden="true" {{ $attributes->class(['shrink-0 rounded-md object-cover inline-flex items-center justify-center bg-brand-100 font-display font-bold text-brand-800', $sizeClass]) }}>{{ $initials }}</span>
@endif
