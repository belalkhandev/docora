@php
    $noun = $doctors->total() === 1 ? ui('common.doctor') : ui('common.doctors');
    $base = fn (?string $specialty) => locale_route('specialties.index', array_filter([
        'specialty' => $specialty,
        'area' => $filters->area,
        'city' => $filters->city,
        'q' => $filters->q,
    ]));
    $activeName = collect($specialties)->firstWhere('slug', $filters->specialty)?->name;
    $field = 'h-11 w-full rounded-lg border border-slate-300 bg-white pl-10 pr-3 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-600 focus:outline-none';
@endphp

<x-layouts.public>
    <div class="mx-auto max-w-site px-4 py-10 sm:px-6 sm:py-14 lg:px-8">
        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-brand-700">{{ ui('home.specialties.indexEyebrow') }}</p>
        <h1 class="mt-3 max-w-3xl font-display text-4xl font-bold tracking-tight text-slate-900 sm:text-5xl">{{ $title }}</h1>
        <p class="mt-4 max-w-2xl text-base leading-7 text-slate-600">{{ $description }}</p>

        <div class="mt-10 grid gap-8 lg:grid-cols-[20rem_1fr] lg:items-start xl:grid-cols-[22rem_1fr]">
            <aside class="lg:sticky lg:top-28">
                <form action="{{ locale_route('specialties.index') }}" class="space-y-3 rounded-2xl border border-slate-200 bg-white p-4">
                    <h2 class="font-display text-lg font-bold text-slate-900">{{ ui('home.specialties.findDoctor') }}</h2>
                    @if ($filters->specialty)
                        <input type="hidden" name="specialty" value="{{ $filters->specialty }}">
                    @endif
                    <div class="relative">
                        <label for="explorer-q" class="sr-only">{{ ui('search.doctorOrService') }}</label>
                        <x-lucide-search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-brand-700" />
                        <input id="explorer-q" type="search" name="q" value="{{ $filters->q }}" placeholder="{{ ui('home.specialties.searchPlaceholder') }}" class="{{ $field }}">
                    </div>
                    <x-doctor.area-picker :areas="$areas" :area="$filters->area" :city="$filters->city" />
                    <x-ui.button type="submit" class="h-11 w-full">{{ ui('search.button') }}</x-ui.button>
                </form>

                <div class="mt-4 rounded-2xl border border-slate-200 bg-white p-4">
                    <h2 class="font-display text-lg font-bold text-slate-900">{{ ui('home.specialties.indexEyebrow') }}</h2>
                    <ul data-lenis-prevent class="thin-scroll mt-3 max-h-80 space-y-1 overflow-y-auto pr-1 lg:max-h-[calc(100vh-27rem)]">
                        <li>
                            <a href="{{ $base(null) }}" @class(['group flex items-center gap-3 rounded-xl px-2.5 py-2 text-sm font-semibold transition-colors', 'bg-brand-50 text-brand-700' => $filters->specialty === null, 'text-slate-700 hover:bg-slate-50' => $filters->specialty !== null])>
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-slate-600"><x-lucide-layout-grid class="h-[18px] w-[18px]" /></span>
                                <span class="min-w-0 flex-1 truncate">{{ ui('search.allSpecialties') }}</span>
                            </a>
                        </li>
                        @foreach ($specialties as $specialty)
                            <li>
                                <a href="{{ $base($specialty->slug) }}" @if ($filters->specialty === $specialty->slug) aria-current="page" @endif @class(['group flex items-center gap-3 rounded-xl px-2.5 py-2 text-sm font-semibold transition-colors', 'bg-brand-50 text-brand-700' => $filters->specialty === $specialty->slug, 'text-slate-700 hover:bg-slate-50' => $filters->specialty !== $specialty->slug])>
                                    <x-landing.specialty-icon :slug="$specialty->slug" :index="$loop->index" size="sm" />
                                    <span class="min-w-0 flex-1 truncate">{{ $specialty->name }}</span>
                                    <span class="shrink-0 text-xs font-medium tabular-nums text-slate-400">{{ ui_number($specialty->doctors_count) }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </aside>

            <section aria-live="polite">
                <div class="flex flex-wrap items-baseline justify-between gap-3">
                    <h2 class="font-display text-2xl font-bold text-slate-900">{{ $activeName ?? ui('home.specialties.doctorsResults') }}</h2>
                    <p class="text-sm text-slate-500">{{ ui('doctors.count', ['count' => ui_number($doctors->total()), 'noun' => $noun]) }}</p>
                </div>
                @if ($filters->q || $filters->area || $filters->city)
                    <p class="mt-2 text-sm text-slate-600">
                        @if ($filters->q){{ ui('home.specialties.resultsFor', ['query' => $filters->q]) }}@endif
                        <a href="{{ locale_route('specialties.index', array_filter(['specialty' => $filters->specialty])) }}" class="ml-2 font-semibold text-brand-700 underline underline-offset-4">{{ ui('home.specialties.clear') }}</a>
                    </p>
                @endif

                @if ($doctors->isNotEmpty())
                    <div data-doctor-grid class="mt-6 grid gap-5 xl:grid-cols-2">
                        @foreach ($doctors as $doctor)
                            <div class="h-full"><x-doctor.card :doctor="$doctor" /></div>
                        @endforeach
                    </div>

                    @if ($doctors->hasMorePages())
                        <div data-view-more-wrap class="mt-6 flex justify-center">
                            <template data-skeleton-template><x-doctor.card-skeleton /></template>
                            <a data-view-more rel="next" href="{{ $doctors->nextPageUrl() }}" class="inline-flex h-11 items-center gap-2 rounded-md border border-slate-300 bg-white px-6 text-sm font-semibold text-slate-700 transition-colors hover:border-brand-600 hover:text-brand-700">
                                <x-lucide-chevron-down class="h-4 w-4" />
                                {{ ui('common.viewMore') }}
                                <span data-remaining class="text-slate-400">({{ ui_number($doctors->total() - $doctors->currentPage() * $doctors->perPage()) }})</span>
                            </a>
                        </div>
                    @else
                        <p data-showing-all role="status" class="py-8 text-center text-sm text-slate-500">{{ ui('doctors.showingAll', ['count' => ui_number($doctors->total()), 'noun' => $noun]) }}</p>
                    @endif
                @else
                    <div class="mt-6 rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-14 text-center">
                        <p class="font-display text-2xl font-bold text-slate-900">{{ ui('doctors.emptyTitle') }}</p>
                        <p class="mx-auto mt-2 max-w-md text-base text-slate-600">{{ ui('doctors.emptyText') }}</p>
                    </div>
                @endif
            </section>
        </div>
    </div>
</x-layouts.public>
