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

<article class="group relative flex h-full flex-col overflow-hidden rounded-xl border border-slate-200 bg-white p-4 transition-colors duration-200 hover:border-brand-600">
    <div class="flex items-start gap-3">
        <a href="{{ $doctor->url }}" tabindex="-1" aria-hidden="true" class="shrink-0">
            <x-doctor.avatar :src="$doctor->photo_url" :initials="$doctor->initials" :alt="$doctor->name" size="xl2" class="rounded-lg object-top" />
        </a>
        <div class="min-w-0 flex-1">
            <a href="{{ $doctor->url }}" class="block min-w-0">
                <h3 class="truncate font-display text-lg font-bold leading-snug text-slate-900 group-hover:text-brand-700">{{ $doctor->name }}</h3>
            </a>
            <p class="flex items-center gap-2 text-xs">
                <span class="truncate font-semibold text-brand-700">{{ $doctor->specialty->name }}</span>
                <span class="inline-flex shrink-0 items-center gap-0.5 font-semibold text-slate-700">
                    <x-lucide-star class="h-3 w-3 fill-accent-500 text-accent-500" />
                    {{ ui_number($doctor->rating, 1) }}
                </span>
            </p>
            <p class="truncate text-xs text-slate-500">{{ $doctor->degrees }}</p>
            <p class="truncate text-xs font-medium text-slate-700">{{ ui('common.yrsExperience', ['count' => ui_number($doctor->years_of_experience)]) }}</p>
        </div>
    </div>

    <p class="mt-3 flex items-start gap-1.5 text-xs text-slate-600">
        <x-lucide-map-pin class="mt-px h-3.5 w-3.5 shrink-0 text-slate-400" />
        <span class="line-clamp-1 min-w-0 flex-1">{{ $places }}</span>
        @if ($doctor->distance_km !== null)
            <span class="shrink-0 font-medium text-brand-700">{{ ui('search.kmAway', ['km' => ui_number($doctor->distance_km, 1)]) }}</span>
        @endif
    </p>

    <div class="mt-3 flex-1 border-t border-slate-100 pt-3">
        <x-doctor.visiting-hours :visits="$doctor->visits" compact />
    </div>

    <div class="mt-3 flex items-center justify-between gap-3">
        <p class="flex items-baseline gap-1">
            <span class="text-lg font-bold text-slate-900">{{ $doctor->min_fee !== null ? ui_currency($doctor->min_fee, $doctor->currency) : ui('common.onRequest') }}</span>
            @if ($doctor->min_fee !== null)
                <span class="text-xs text-slate-400">/ {{ mb_strtolower(ui('common.visitFee')) }}</span>
            @endif
        </p>
        <div class="flex items-center gap-2">
            <x-ui.button variant="secondary" size="sm" :href="$doctor->url" class="h-9 px-3">{{ ui('common.viewProfile') }}</x-ui.button>
            <x-ui.button size="sm" :href="$bookUrl" class="h-9 px-4">{{ ui('common.bookNow') }}</x-ui.button>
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
