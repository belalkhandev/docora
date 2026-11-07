@props(['specialty', 'index' => 0])

<a href="{{ locale_route('specialties.show', ['specialty' => $specialty->slug]) }}" class="group flex h-full flex-col items-center rounded-2xl border border-slate-200 bg-white px-4 pb-6 pt-8 text-center transition-all duration-300 hover:-translate-y-1.5 hover:border-brand-600 hover:shadow-lg hover:shadow-brand-900/10">
    <x-landing.specialty-icon :slug="$specialty->slug" :index="$index" />
    <span class="mt-5 text-base font-semibold leading-snug text-slate-900">{{ $specialty->name }}</span>
    <span class="mt-2 inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600">{{ ui_number($specialty->doctors_count) }} {{ $specialty->doctors_count === 1 ? ui('common.doctor') : ui('common.doctors') }}</span>
</a>
