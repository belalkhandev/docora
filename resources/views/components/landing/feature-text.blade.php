@props(['copy'])

<div data-reveal {{ $attributes }}>
    <p class="text-xs font-semibold uppercase tracking-[0.16em] text-brand-700">{{ $copy['eyebrow'] }}</p>
    <h2 class="mt-3 font-display text-3xl font-bold leading-tight tracking-tight text-slate-900 sm:text-[2.5rem]">{{ $copy['title'] }}</h2>
    <p class="mt-5 text-lg leading-8 text-slate-600">{{ $copy['description'] }}</p>
    <ul class="mt-7 space-y-3.5">
        @foreach ($copy['features'] as $feature)
            <li class="flex gap-3 text-base leading-7 text-slate-800"><x-lucide-check class="mt-1 h-5 w-5 shrink-0 text-brand-700" />{{ $feature }}</li>
        @endforeach
    </ul>
</div>
