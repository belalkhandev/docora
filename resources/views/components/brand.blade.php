@props(['tone' => 'dark', 'compact' => false, 'href' => null])

@php($light = $tone === 'light')

<a href="{{ $href ?? locale_route('home') }}" aria-label="{{ config('docora.site.name') }}" class="inline-flex items-center gap-2.5">
    <span @class(['flex h-8 w-8 shrink-0 items-center justify-center rounded-md', 'bg-white text-brand-700' => $light, 'bg-brand-600 text-white' => ! $light])>
        <x-lucide-plus class="h-5 w-5" stroke-width="2.75" />
    </span>
    @unless ($compact)
        <span @class(['font-display text-[1.35rem] font-bold leading-none tracking-tight', 'text-white' => $light, 'text-slate-900' => ! $light])>{{ config('docora.site.name') }}</span>
    @endunless
</a>
