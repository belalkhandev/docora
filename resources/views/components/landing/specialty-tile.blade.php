@props(['specialty', 'index' => 0])

<a href="{{ locale_route('specialties.show', ['specialty' => $specialty->slug]) }}" class="group flex h-full flex-col items-center rounded-xl border border-slate-200 bg-white px-1.5 pb-3 pt-3.5 text-center transition-all duration-300 hover:border-brand-600 hover:shadow-lg hover:shadow-brand-900/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 md:rounded-2xl md:px-4 md:pb-6 md:pt-8 md:hover:-translate-y-1.5">
    <x-landing.specialty-icon :slug="$specialty->slug" :index="$index" />
    <span class="mt-2 break-words text-xs font-semibold leading-snug text-slate-900 md:mt-5 md:text-base">{{ $specialty->name }}</span>
    <span class="mt-auto hidden items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-center text-xs font-medium text-slate-600 md:mt-2 md:inline-flex">{{ ui_number($specialty->doctors_count) }} {{ $specialty->doctors_count === 1 ? ui('common.doctor') : ui('common.doctors') }}</span>
</a>
