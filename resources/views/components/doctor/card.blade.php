@props(['doctor'])

@php
    $bookUrl = Route::has('doctors.book') ? locale_route('doctors.book', ['doctor' => $doctor->slug]) : $doctor->url;
    $places = collect([...collect($doctor->areas)->pluck('name')->all(), $doctor->city])->filter()->implode(', ');
    $social = $doctor->social;
    $rail = [
        ['facebook', 'Facebook', $social['facebook'] ?? '', 'facebook', 'hover:text-[#1877F2]'],
        ['youtube', 'YouTube', $social['youtube'] ?? '', 'youtube', 'hover:text-[#FF0000]'],
        ['website', 'Website', $social['website'] ?? '', 'globe', 'hover:text-brand-700'],
        ['linkedin', 'LinkedIn', $social['linkedin'] ?? '', 'linkedin', 'hover:text-[#0A66C2]'],
    ];
@endphp

<article class="group relative flex h-full overflow-hidden rounded-2xl border border-slate-200 bg-white p-3 transition-all duration-300 hover:border-brand-600 hover:shadow-lg hover:shadow-brand-900/10 max-sm:flex-col">
    <a href="{{ $doctor->url }}" tabindex="-1" aria-hidden="true" class="relative block shrink-0 self-stretch overflow-hidden rounded-xl bg-brand-50 max-sm:h-56 sm:w-44 lg:w-48">
        @if ($doctor->photo_url)
            <img src="{{ $doctor->photo_url }}" alt="{{ $doctor->name }}" width="192" height="256" loading="lazy" decoding="async" referrerpolicy="no-referrer" class="absolute inset-0 h-full w-full object-cover object-top transition-transform duration-500 group-hover:scale-105">
        @else
            <span class="absolute inset-0 flex items-center justify-center bg-brand-100 font-display text-5xl font-bold text-brand-800">{{ $doctor->initials }}</span>
        @endif
        <span class="absolute bottom-2 left-2 inline-flex items-center gap-1 rounded-full bg-white/95 px-2.5 py-1 text-xs font-bold text-slate-900 shadow-sm">
            <x-lucide-star class="h-3.5 w-3.5 fill-accent-500 text-accent-500" />
            {{ ui_number($doctor->rating, 1) }}
        </span>
    </a>

    <div class="flex min-w-0 flex-1 flex-col pl-4 pr-1 pt-1 max-sm:px-1 max-sm:pt-4">
        <p class="truncate text-xs font-semibold uppercase tracking-wide text-brand-700">{{ $doctor->specialty->name }}</p>
        <a href="{{ $doctor->url }}" class="mt-1 block min-w-0">
            <h3 class="truncate font-display text-xl font-bold leading-snug text-slate-900 group-hover:text-brand-700">{{ $doctor->name }}</h3>
        </a>
        <p class="mt-0.5 line-clamp-1 text-sm text-slate-500">{{ $doctor->degrees }}</p>
        <p class="mt-1 text-sm font-medium text-slate-700">{{ ui('common.yrsExperience', ['count' => ui_number($doctor->years_of_experience)]) }}</p>

        <p class="mt-3 flex items-start gap-1.5 text-sm text-slate-600">
            <x-lucide-map-pin class="mt-0.5 h-4 w-4 shrink-0 text-slate-400" />
            <span class="line-clamp-1 min-w-0 flex-1">{{ $places }}</span>
            @if ($doctor->distance_km !== null)
                <span class="shrink-0 font-medium text-brand-700">{{ ui('search.kmAway', ['km' => ui_number($doctor->distance_km, 1)]) }}</span>
            @endif
        </p>

        <div class="mt-2 flex-1">
            <x-doctor.visiting-hours :visits="$doctor->visits" compact />
        </div>

        <div class="mt-4 flex flex-wrap items-center justify-between gap-x-3 gap-y-3 border-t border-slate-100 pt-3">
            <p class="flex items-baseline gap-1">
                <span class="text-xl font-bold text-slate-900">{{ $doctor->min_fee !== null ? ui_currency($doctor->min_fee, $doctor->currency) : ui('common.onRequest') }}</span>
                @if ($doctor->min_fee !== null)
                    <span class="text-xs text-slate-400">/ {{ mb_strtolower(ui('common.visitFee')) }}</span>
                @endif
            </p>
            <div class="flex items-center gap-2">
                <x-ui.button variant="secondary" size="sm" :href="$doctor->url" class="h-9 px-3">{{ ui('common.viewProfile') }}</x-ui.button>
                @if ($doctor->accepts_appointments)
                    <x-ui.button size="sm" :href="$bookUrl" class="h-9 px-4">{{ ui('common.bookNow') }}</x-ui.button>
                @endif
            </div>
        </div>
    </div>

    <div class="pointer-events-none absolute right-0 top-3 z-10 flex translate-x-full flex-col gap-0.5 p-1 opacity-0 transition duration-300 ease-out group-focus-within:pointer-events-auto group-focus-within:translate-x-0 group-focus-within:opacity-100 group-hover:pointer-events-auto group-hover:translate-x-0 group-hover:opacity-100">
        @foreach ($rail as [$key, $label, $href, $icon, $hover])
            @continue($href === '' && ! in_array($key, ['website', 'linkedin'], true))
            <a href="{{ $href !== '' ? $href : $doctor->url }}" @if ($href !== '') target="_blank" rel="noopener noreferrer" @endif title="{{ $label }}" aria-label="{{ $label }} - {{ $doctor->name }}" class="flex h-8 w-8 items-center justify-center rounded-md text-slate-500 transition-colors hover:bg-slate-100 {{ $hover }}">
                <x-doctor.social-icon :name="$icon" class="h-[18px] w-[18px]" />
            </a>
        @endforeach
    </div>
</article>
