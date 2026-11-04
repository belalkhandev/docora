@props(['value', 'count' => null])

<span {{ $attributes->class('inline-flex items-center gap-1 text-sm') }}>
    <svg class="size-4 text-amber-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M10 1.5l2.6 5.3 5.9.9-4.3 4.1 1 5.8L10 14.8l-5.2 2.8 1-5.8L1.5 7.7l5.9-.9L10 1.5z"/></svg>
    <span class="font-semibold">{{ number_format($value, 1) }}</span>
    @if ($count !== null)
        <span class="text-slate-500">({{ number_format($count) }})</span>
    @endif
</span>
