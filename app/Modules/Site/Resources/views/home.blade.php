@php
    $hero = ui('home.hero');
    $cities = collect($areas)->pluck('city')->unique()->values();
    $iconFor = [
        'cardiology' => 'heart-pulse', 'dermatology' => 'sparkles', 'pediatrics' => 'baby', 'orthopedics' => 'bone',
        'neurology' => 'brain', 'gynecology' => 'flower-2', 'ent' => 'ear', 'endocrinology' => 'droplet',
        'gastroenterology' => 'pill', 'ophthalmology' => 'eye', 'psychiatry' => 'smile',
    ];
    $topSpecialties = collect($specialties)->sortByDesc('doctors_count')->take(6);
@endphp

<x-layouts.public>
    <div class="bg-white">
    <div data-auto-locate='@json($centres)' hidden></div>

    <section class="relative isolate -mt-[5.25rem] overflow-hidden border-b border-slate-200 bg-gradient-to-b from-brand-50 via-white to-white">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10 [background-image:radial-gradient(var(--color-brand-200)_1.2px,transparent_1.2px)] [background-size:24px_24px] [mask-image:linear-gradient(to_bottom,black,transparent_80%)]"></div>
        <div aria-hidden="true" class="pointer-events-none absolute -left-24 top-8 -z-10 h-72 w-72 rounded-full bg-brand-200/50 blur-3xl"></div>
        <div aria-hidden="true" class="pointer-events-none absolute -right-24 top-40 -z-10 h-72 w-72 rounded-full bg-accent-100/70 blur-3xl"></div>

        <div class="mx-auto max-w-6xl px-4 pt-[8.5rem] text-center sm:px-6 sm:pt-[10rem] lg:px-8">
            <div data-reveal data-immediate data-delay="0.08">
                <h1 class="font-display text-4xl font-bold leading-[1.15] tracking-[-0.03em] text-slate-900 sm:text-[clamp(1.75rem,4.4vw,3.5rem)]"><span class="block text-balance sm:whitespace-nowrap">{{ $hero['title'] }}</span><span class="block text-balance bg-gradient-to-r from-brand-600 to-brand-400 bg-clip-text text-transparent sm:whitespace-nowrap">{{ $hero['titleAccent'] }}</span></h1>
            </div>
            <div data-reveal data-immediate data-delay="0.18" data-y="20">
                <p class="mx-auto mt-6 max-w-2xl text-lg leading-8 text-slate-600">{{ $hero['description'] }}</p>
            </div>
            <div data-reveal data-immediate data-delay="0.3" data-y="24">
                <x-doctor.search-form :areas="$areas" :specialties="$specialties" class="mx-auto mt-10 max-w-5xl text-left" />
            </div>
            <div data-reveal data-immediate data-delay="0.42" data-y="12">
                <div class="mt-6 flex flex-wrap items-center justify-center gap-2">
                    <span class="mr-1 text-sm text-slate-500">{{ $hero['popularSpecialties'] }}</span>
                    @foreach ($topSpecialties as $specialty)
                        <a href="{{ locale_route('specialties.show', ['specialty' => $specialty->slug]) }}" class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white px-3.5 py-1.5 text-sm font-medium text-slate-700 transition-colors hover:border-brand-600 hover:text-brand-700">
                            <x-dynamic-component :component="'lucide-'.($iconFor[$specialty->slug] ?? 'stethoscope')" class="h-3.5 w-3.5 text-brand-600" />
                            {{ $specialty->name }}
                        </a>
                    @endforeach
                </div>
            </div>
            <div data-reveal data-immediate data-delay="0.5" data-y="12">
                <ul class="mt-8 flex flex-wrap justify-center gap-x-8 gap-y-2">
                    @foreach ($hero['assurances'] as $item)
                        <li class="flex items-center gap-2 text-sm text-slate-700">
                            <x-lucide-check class="h-4 w-4 text-brand-600" stroke-width="2.5" />
                            {{ $item }}
                        </li>
                    @endforeach
                </ul>
            </div>
            <div data-reveal data-immediate data-delay="0.58" data-y="12">
                <dl class="mx-auto mt-12 grid max-w-3xl grid-cols-3 divide-x divide-slate-200 rounded-t-2xl border border-b-0 border-slate-200 bg-white/70 backdrop-blur">
                    @foreach ([[$featured->total(), ui('common.doctors')], [count($specialties), $hero['stats']['specialties']], [count($areas), $hero['stats']['areas']]] as [$value, $label])
                        <div class="px-3 py-5 sm:py-6">
                            <dt class="font-display text-3xl font-bold tabular-nums text-slate-900 sm:text-4xl">{{ ui_number($value) }}</dt>
                            <dd class="mt-1 text-xs font-medium uppercase tracking-[0.12em] text-slate-500 sm:text-sm">{{ $label }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>
        </div>
    </section>

    <x-landing.section id="specialties" :eyebrow="ui('home.specialties.eyebrow')" :title="ui('home.specialties.title')" :description="ui('home.specialties.description')">
        <ul data-stagger class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6">
            @foreach (collect($specialties)->take(11) as $specialty)
                <li data-stagger-item><x-landing.specialty-tile :specialty="$specialty" :index="$loop->index" /></li>
            @endforeach
            <li data-stagger-item>
                <a href="{{ locale_route('specialties.index') }}" class="group flex h-full flex-col items-center rounded-2xl border border-slate-200 bg-white px-4 pb-6 pt-8 text-center transition-all duration-300 hover:-translate-y-1.5 hover:border-brand-600 hover:shadow-lg hover:shadow-brand-900/10">
                    <span class="flex h-[4.5rem] w-[4.5rem] items-center justify-center rounded-2xl bg-slate-100 text-slate-600 transition-all duration-300 group-hover:-rotate-3 group-hover:scale-105 group-hover:bg-brand-600 group-hover:text-white">
                        <x-lucide-layout-grid class="h-8 w-8" stroke-width="1.75" />
                    </span>
                    <span class="mt-5 text-base font-semibold leading-snug text-slate-900">{{ ui('home.specialties.viewAll') }}</span>
                    <span class="mt-2 inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600">{{ ui_number(count($specialties)) }} {{ ui('home.specialties.total') }}</span>
                </a>
            </li>
        </ul>
    </x-landing.section>

    <x-landing.section :eyebrow="$near ? ui('home.featured.nearEyebrow') : ui('home.featured.eyebrow')" :title="$near ? ui('home.featured.nearTitle') : ui('home.featured.title')"  class="border-y border-slate-200">
        <x-slot:action>
            <a href="{{ locale_route('doctors.index') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-brand-700 underline decoration-brand-300 underline-offset-4 hover:decoration-brand-700">
                {{ ui('home.featured.seeAll', ['count' => ui_number($featured->total())]) }}
                <x-lucide-arrow-right class="h-4 w-4" />
            </a>
        </x-slot:action>

        <div data-stagger class="grid gap-5 lg:grid-cols-2">
            @foreach ($featured as $doctor)
                <div data-stagger-item class="h-full"><x-doctor.card :doctor="$doctor" /></div>
            @endforeach
        </div>
    </x-landing.section>

    <x-landing.section id="areas" :eyebrow="ui('home.areas.eyebrow')" :title="ui('home.areas.title')" :description="ui('home.areas.description')">
        <dl data-stagger class="border-t border-slate-300">
            @foreach ($cities as $city)
                <div data-stagger-item class="grid gap-3 border-b border-slate-200 py-6 md:grid-cols-[14rem_1fr] md:items-baseline">
                    <dt class="font-display text-2xl font-bold text-slate-900">{{ $city }}</dt>
                    <dd class="flex flex-wrap gap-x-7 gap-y-3">
                        @foreach (collect($areas)->where('city', $city) as $area)
                            <a href="{{ locale_route('areas.show', ['city' => $area->city_slug, 'area' => $area->slug]) }}" class="group text-base text-slate-700">
                                <span class="underline decoration-slate-300 underline-offset-4 group-hover:text-brand-800 group-hover:decoration-brand-700">{{ $area->name }}</span>
                                <sup class="ml-1 text-xs tabular-nums text-slate-400">{{ ui_number($area->doctors_count) }}</sup>
                            </a>
                        @endforeach
                    </dd>
                </div>
            @endforeach
        </dl>
    </x-landing.section>

    <x-landing.section id="how-it-works" :eyebrow="ui('home.how.eyebrow')" :title="ui('home.how.title')" class="border-t border-slate-200">
        <ol data-stagger class="grid gap-10 md:grid-cols-3 md:gap-8">
            @foreach (ui('home.how.steps') as $index => $step)
                <li data-stagger-item class="border-t-2 border-brand-800 pt-6">
                    <span class="font-display text-5xl font-bold text-brand-600">{{ str_pad(ui_number($index + 1), 2, ui_number(0), STR_PAD_LEFT) }}</span>
                    <h3 class="mt-5 font-display text-2xl font-bold text-slate-900">{{ $step['title'] }}</h3>
                    <p class="mt-2 max-w-sm text-base leading-7 text-slate-600">{{ $step['description'] }}</p>
                </li>
            @endforeach
        </ol>
    </x-landing.section>

    @php($ai = ui('home.ai'))
    <section class="bg-brand-900">
        <div class="mx-auto grid max-w-site items-center gap-12 px-4 py-16 sm:px-6 sm:py-24 lg:grid-cols-2 lg:gap-20 lg:px-8">
            <div data-reveal>
                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-brand-300">{{ $ai['eyebrow'] }}</p>
                <h2 class="mt-3 font-display text-3xl font-bold leading-tight tracking-tight text-white sm:text-[2.6rem]">{{ $ai['title'] }}</h2>
                <p class="mt-4 max-w-lg text-base leading-7 text-brand-100">{{ $ai['description'] }}</p>
                <a href="{{ locale_route('ai.assistant') }}" class="mt-8 inline-flex h-11 items-center gap-2 rounded-md bg-white px-5 text-sm font-semibold text-brand-900 hover:bg-brand-50">
                    {{ $ai['cta'] }}
                    <x-lucide-arrow-right class="h-4 w-4" />
                </a>
                <p class="mt-5 text-xs text-brand-300">{{ $ai['note'] }}</p>
            </div>
            <div data-reveal data-delay="0.15" class="rounded-lg border border-brand-700 bg-brand-950/40 p-5 sm:p-7">
                <p class="ml-auto w-fit max-w-[85%] rounded-lg rounded-br-none bg-brand-700 px-4 py-3 text-sm leading-6 text-white">{{ $ai['sampleQuestion'] }}</p>
                <div class="mt-4 max-w-[92%] rounded-lg rounded-bl-none bg-white p-5">
                    <p class="text-[0.65rem] font-semibold uppercase tracking-[0.16em] text-slate-500">{{ $ai['suggested'] }}</p>
                    <p class="mt-1 font-display text-2xl font-bold text-slate-900">{{ $ai['sampleSpecialty'] }}</p>
                    <p class="mt-2 text-sm leading-6 text-slate-600">{{ $ai['sampleAnswer'] }}</p>
                    <p class="mt-4 border-t border-slate-100 pt-3 text-sm font-semibold text-brand-700">{{ $ai['sampleFooter'] }}</p>
                </div>
            </div>
        </div>
    </section>

    @php($doctorsCopy = ui('home.forDoctors'))
    <section id="for-doctors" class="scroll-mt-24 border-b border-slate-200 py-16 sm:py-24">
        <div class="mx-auto grid max-w-site gap-12 px-4 sm:px-6 lg:grid-cols-[1fr_1.5fr] lg:gap-20 lg:px-8">
            <div data-reveal class="lg:sticky lg:top-28 lg:self-start">
                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-brand-700">{{ $doctorsCopy['eyebrow'] }}</p>
                <h2 class="mt-3 font-display text-3xl font-bold leading-tight tracking-tight text-slate-900 sm:text-[2.6rem]">{{ $doctorsCopy['title'] }}</h2>
                <p class="mt-4 max-w-md text-base leading-7 text-slate-600">{{ $doctorsCopy['description'] }}</p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <x-ui.button :href="locale_route('register')" class="h-11 px-5">{{ $doctorsCopy['cta'] }}</x-ui.button>
                    <x-ui.button variant="secondary" :href="locale_route('login')" class="h-11 px-5">{{ $doctorsCopy['login'] }}</x-ui.button>
                </div>
            </div>

            <dl data-stagger class="grid gap-x-10 sm:grid-cols-2">
                @foreach ($doctorsCopy['features'] as $index => $feature)
                    <div data-stagger-item class="border-t border-slate-200 py-6">
                        <dt class="flex items-baseline gap-3">
                            <span class="font-display text-sm text-slate-400">{{ str_pad(ui_number($index + 1), 2, ui_number(0), STR_PAD_LEFT) }}</span>
                            <span class="font-display text-xl font-bold text-slate-900">{{ $feature['title'] }}</span>
                        </dt>
                        <dd class="mt-2 pl-8 text-sm leading-6 text-slate-600">{{ $feature['description'] }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </section>

    @php($testimonials = ui('home.testimonials.items'))
    <x-landing.section :eyebrow="ui('home.testimonials.eyebrow')" :title="ui('home.testimonials.title')">
        <div class="grid gap-12 lg:grid-cols-[1.5fr_1fr] lg:gap-20">
            <div data-reveal>
                <figure>
                    <blockquote class="font-display text-3xl font-bold leading-snug text-slate-900 sm:text-4xl sm:leading-snug">“{{ $testimonials[0]['quote'] }}”</blockquote>
                    <figcaption class="mt-8 text-sm text-slate-600"><span class="font-semibold text-slate-900">{{ $testimonials[0]['name'] }}</span> · {{ $testimonials[0]['detail'] }}</figcaption>
                </figure>
            </div>
            <div data-stagger class="space-y-8">
                @foreach (array_slice($testimonials, 1) as $item)
                    <div data-stagger-item>
                        <figure class="border-l-2 border-brand-700 pl-6">
                            <blockquote class="text-base leading-7 text-slate-700">“{{ $item['quote'] }}”</blockquote>
                            <figcaption class="mt-3 text-sm text-slate-600"><span class="font-semibold text-slate-900">{{ $item['name'] }}</span> · {{ $item['detail'] }}</figcaption>
                        </figure>
                    </div>
                @endforeach
            </div>
        </div>
    </x-landing.section>

    <x-landing.section id="faq" :eyebrow="ui('home.faq.eyebrow')" :title="ui('home.faq.title')" class="border-t border-slate-200">
        <div class="max-w-4xl border-t border-slate-300">
            @foreach (ui('home.faq.items') as $item)
                <details class="group border-b border-slate-200">
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-6 py-5 font-display text-xl font-bold text-slate-900 [&::-webkit-details-marker]:hidden">
                        {{ $item['question'] }}
                        <x-lucide-plus class="h-5 w-5 shrink-0 text-slate-400 transition-transform group-open:rotate-45" />
                    </summary>
                    <p class="max-w-2xl pb-6 text-base leading-7 text-slate-600">{{ $item['answer'] }}</p>
                </details>
            @endforeach
        </div>
    </x-landing.section>

    @php($cta = ui('home.cta'))
    <section class="bg-brand-800">
        <div class="mx-auto flex max-w-site flex-col gap-8 px-4 py-16 sm:px-6 lg:flex-row lg:items-center lg:justify-between lg:px-8 lg:py-20">
            <h2 class="max-w-2xl font-display text-3xl font-bold leading-tight tracking-tight text-white sm:text-5xl sm:leading-tight">{{ $cta['title'] }} <span class="text-brand-200">{{ $cta['titleAccent'] }}</span></h2>
            <div class="flex flex-wrap gap-3">
                <a href="{{ locale_route('doctors.index') }}" class="inline-flex h-12 items-center rounded-md bg-white px-6 text-sm font-semibold text-brand-900 hover:bg-brand-50">{{ $cta['find'] }}</a>
                <a href="{{ locale_route('register') }}" class="inline-flex h-12 items-center rounded-md border border-brand-500 px-6 text-sm font-semibold text-white hover:bg-brand-700">{{ $cta['doctor'] }}</a>
            </div>
        </div>
    </section>
    </div>
</x-layouts.public>
