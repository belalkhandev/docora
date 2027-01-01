@php
    $subject = $specialtyName ? ui('doctors.titleSpecialty', ['specialty' => $specialtyName]) : ui('doctors.titleAll');
    $pageHeading = $areaName ? ui('doctors.titleInArea', ['subject' => $subject, 'area' => $areaName]) : ($specialtyName ? $subject : ui('doctors.findTitle'));
    $query = fn (array $changes) => '?'.http_build_query(array_filter([...request()->except('page'), ...$changes], fn ($value) => $value !== null && $value !== ''));
    $noun = $doctors->total() === 1 ? ui('common.doctor') : ui('common.doctors');
    $values = ['q' => $filters->q, 'area' => $filters->area, 'city' => $filters->city, 'specialty' => $filters->specialty, 'near' => $filters->near];
@endphp

<x-layouts.public>
    <div class="mx-auto max-w-site px-4 py-10 sm:px-6 sm:py-14 lg:px-8">
        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-brand-700">{{ ui('doctors.count', ['count' => ui_number($doctors->total()), 'noun' => $noun]) }}</p>
        <h1 class="mt-3 font-display text-4xl font-bold tracking-tight text-slate-900 sm:text-5xl">{{ $pageHeading }}</h1>

        <x-doctor.search-form :areas="$areas" :specialties="$specialties" :values="$values" class="mt-8" />

        @if ($nearby)
            <section class="mt-5 rounded-lg border border-brand-200 bg-brand-50/60 p-4">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="flex items-center gap-2 text-sm font-semibold text-slate-900">
                            <x-lucide-locate-fixed class="h-4 w-4 text-brand-600" />
                            {{ ui('search.nearTitle') }}
                        </p>
                        <p class="mt-0.5 text-xs text-slate-500">{{ ui('search.nearHint') }}</p>
                    </div>
                    <a href="{{ locale_route('doctors.index').$query(['near' => null, 'area' => null]) }}" class="inline-flex items-center gap-1 text-xs font-medium text-slate-600 hover:text-slate-900">
                        <x-lucide-x class="h-3.5 w-3.5" />
                        {{ ui('search.clearLocation') }}
                    </a>
                </div>
                <div class="mt-3">
                    <p class="text-[0.68rem] font-semibold uppercase tracking-wider text-slate-500">{{ ui('search.nearAreas') }}</p>
                    <ul class="mt-2 flex flex-wrap gap-2">
                        @foreach ($nearby as $area)
                            @php($active = $filters->area === $area['slug'])
                            <li>
                                <a href="{{ locale_route('doctors.index').$query(['area' => $active ? null : $area['slug']]) }}" @if ($active) aria-current="true" @endif @class(['inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-medium', 'border-brand-700 bg-brand-700 text-white' => $active, 'border-slate-200 bg-white text-slate-700 hover:border-brand-600 hover:text-brand-700' => ! $active])>
                                    {{ $area['name'] }}
                                    <span @class(['text-brand-100' => $active, 'text-slate-500' => ! $active])>{{ ui('search.kmAway', ['km' => ui_number($area['km'], 1)]) }} · {{ ui_number($area['count']) }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </section>
        @endif

        @if ($doctors->isNotEmpty())
            <div data-doctor-grid class="mt-8 grid gap-5 lg:grid-cols-2">
                @foreach ($doctors as $doctor)
                    <div data-reveal data-y="20" @if ($loop->index < 2) data-immediate @endif class="h-full"><x-doctor.card :doctor="$doctor" heading="h2" :eager="$loop->index < 2" /></div>
                @endforeach
            </div>

            @if ($doctors->hasMorePages())
                <div data-view-more-wrap class="mt-6 flex justify-center">
                    <template data-skeleton-template><x-doctor.card-skeleton /></template>
                    <a data-view-more rel="next" href="{{ $doctors->nextPageUrl() }}" class="inline-flex h-11 items-center gap-2 rounded-md border border-slate-300 bg-white px-6 text-sm font-semibold text-slate-700 transition-colors hover:border-brand-600 hover:text-brand-700 aria-disabled:opacity-60">
                        <x-lucide-chevron-down class="h-4 w-4" />
                        {{ ui('common.viewMore') }}
                        <span data-remaining class="text-slate-500">({{ ui_number($doctors->total() - $doctors->currentPage() * $doctors->perPage()) }})</span>
                    </a>
                </div>
            @else
                <p data-showing-all role="status" class="py-8 text-center text-sm text-slate-500">{{ ui('doctors.showingAll', ['count' => ui_number($doctors->total()), 'noun' => $noun]) }}</p>
            @endif
        @else
            <div class="mt-8 border-y border-slate-200 py-16">
                <p class="font-display text-2xl font-bold text-slate-900">{{ ui('doctors.emptyTitle') }}</p>
                <p class="mt-2 max-w-md text-base text-slate-600">{{ ui('doctors.emptyText') }}</p>
            </div>
        @endif
    </div>
</x-layouts.public>
