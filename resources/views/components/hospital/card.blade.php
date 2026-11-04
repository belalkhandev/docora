@props(['hospital'])

<a href="{{ $hospital->url }}" class="group flex h-full flex-col rounded-xl border border-slate-200 bg-white p-6 transition-all duration-300 hover:-translate-y-1 hover:border-brand-600">
    <div class="flex items-start justify-between gap-3">
        <span class="rounded-md bg-brand-50 px-2.5 py-1 text-[0.68rem] font-semibold uppercase tracking-[0.1em] text-brand-700">{{ $hospital->ownership === 'Government' ? ui('hospitals.government') : ui('hospitals.private') }}</span>
        <x-lucide-arrow-up-right class="h-5 w-5 text-slate-400 transition-colors group-hover:text-brand-600" />
    </div>

    <h3 class="mt-5 font-display text-2xl font-bold leading-snug text-slate-900">{{ $hospital->name }}</h3>
    <p class="mt-3 flex items-start gap-2 text-sm text-slate-600">
        <x-lucide-map-pin class="mt-0.5 h-4 w-4 shrink-0 text-brand-600" />
        <span class="line-clamp-2">{{ $hospital->area }}, {{ $hospital->city }}</span>
    </p>

    <dl class="mt-auto flex items-center gap-5 border-t border-slate-100 pt-5 text-sm text-slate-600">
        <div class="flex items-center gap-2">
            <x-lucide-bed-double class="h-4 w-4 text-slate-400" />
            <dd>{{ ui('hospitals.beds', ['count' => ui_number((int) $hospital->beds)]) }}</dd>
        </div>
        <div class="flex items-center gap-2">
            <x-lucide-stethoscope class="h-4 w-4 text-slate-400" />
            <dd>{{ $hospital->doctors_count === 1 ? ui('hospitals.oneDoctor') : ui('hospitals.doctors', ['count' => ui_number($hospital->doctors_count)]) }}</dd>
        </div>
    </dl>
</a>
