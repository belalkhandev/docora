@props(['plan', 'href', 'featured' => false])

<article data-stagger-item @class(['relative flex flex-col overflow-hidden rounded-2xl bg-white p-7', 'border-2 border-brand-600 shadow-xl shadow-brand-600/10' => $featured, 'border border-slate-200' => ! $featured])>
    @isset($plan['off'])
        <span class="absolute -right-14 top-8 w-52 rotate-45 bg-[#E11D48] py-2 text-center text-base font-bold uppercase tracking-wide text-white shadow-md shadow-[#E11D48]/30">{{ $plan['off'] }}</span>
    @endisset
    <span class="text-sm font-bold text-brand-700">{{ $plan['tag'] }}</span>
    <h3 @class(['mt-3 font-display text-2xl font-bold leading-snug text-slate-900', 'pr-10' => isset($plan['off'])])>{{ $plan['name'] }}</h3>
    <p class="mt-2 min-h-[4.5rem] text-sm leading-6 text-slate-600">{{ $plan['description'] }}</p>
    <p class="mt-5 flex flex-wrap items-baseline gap-x-2 gap-y-0">
        @isset($plan['was'])
            <span class="w-full text-lg font-semibold text-slate-400 line-through decoration-2" aria-label="{{ $plan['was'] }}">{{ $plan['was'] }}</span>
        @endisset
        <span class="font-display text-5xl font-bold tracking-tight text-slate-900">{{ $plan['price'] }}</span>
        <span class="text-lg font-semibold text-slate-500">{{ $plan['period'] }}</span>
    </p>
    {{ $slot }}
    <ul class="mt-6 flex-1 space-y-3 border-t border-slate-200 pt-6 text-sm leading-6">
        @foreach ($plan['features'] as $feature)
            <li class="flex gap-3 text-slate-800"><x-lucide-check class="mt-1 h-4 w-4 shrink-0 text-brand-600" />{{ $feature }}</li>
        @endforeach
    </ul>
    <x-ui.button size="lg" :variant="$featured ? 'primary' : 'secondary'" :href="$href" class="mt-8 w-full">{{ $plan['cta'] }}</x-ui.button>
</article>
