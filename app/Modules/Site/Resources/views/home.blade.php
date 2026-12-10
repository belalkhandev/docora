@php
    $hero = ui('home.hero');
    $topSpecialties = collect($specialties)->sortByDesc('doctors_count')->take(6);
    $heroDoctors = collect($featured->items())->filter(fn ($doctor) => filled($doctor->photo_url))->take(3)->values();
    $showFaces = $heroDoctors->count() === 3;
@endphp

<x-layouts.public>
    <div class="bg-white">
    <div data-auto-locate='@json($centres)' hidden></div>

    <section class="relative -mt-16 border-b border-slate-200 bg-white md:-mt-[5.25rem]">
        <div class="mx-auto max-w-site px-4 pb-10 pt-28 sm:px-6 sm:pb-14 sm:pt-32 lg:px-8">
            <div class="grid items-center gap-8 lg:grid-cols-[minmax(0,1.5fr)_minmax(0,1fr)] lg:gap-14">
                <div>
                    <div data-reveal data-immediate data-delay="0.08">
                        <h1 class="font-display text-[2.25rem] font-bold leading-[1.08] tracking-[-0.035em] text-slate-900 min-[400px]:text-[2.5rem] sm:text-[clamp(2.5rem,6.2vw,3.75rem)] lg:text-[clamp(2.5rem,3.9vw,3.5rem)]"><span class="block text-balance">{{ $hero['title'] }}</span><span class="block text-balance text-brand-700">{{ $hero['titleAccent'] }}</span></h1>
                    </div>
                    <div data-reveal data-immediate data-delay="0.18" data-y="20">
                        <p class="mt-5 max-w-xl text-base leading-7 text-slate-600 sm:text-lg sm:leading-8">{{ $hero['description'] }}</p>
                    </div>
                    @if ($showFaces)
                        <div data-reveal data-immediate data-delay="0.26" data-y="12" class="mt-6 flex items-center gap-3 lg:hidden">
                            <span class="flex -space-x-2.5" aria-hidden="true">
                                @foreach ($heroDoctors as $doctor)
                                    <img src="{{ $doctor->photo_url }}" alt="" width="40" height="40" loading="lazy" decoding="async" referrerpolicy="no-referrer" class="h-10 w-10 rounded-full bg-brand-100 object-cover object-top ring-2 ring-white">
                                @endforeach
                            </span>
                            <span class="flex items-center gap-1.5 text-sm font-medium text-slate-700"><x-lucide-badge-check class="h-4 w-4 shrink-0 text-brand-700" />{{ $hero['assurances'][0] }}</span>
                        </div>
                    @endif
                    <div x-data data-reveal data-immediate data-delay="0.3" data-y="24" class="relative z-30 md:hidden">
                        <button type="button" @click="$dispatch('search-open', { trigger: $el })" aria-haspopup="dialog" class="mt-7 flex h-14 w-full max-w-xl items-center gap-3 rounded-full border border-slate-300 bg-white py-1.5 pl-1.5 pr-5 text-left shadow-sm shadow-brand-900/5 transition-colors hover:border-brand-600 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-brand-700 text-white"><x-lucide-search class="h-5 w-5" /></span>
                            <span class="min-w-0 flex-1 truncate text-base text-slate-500">{{ ui('search.tapPlaceholder') }}</span>
                        </button>
                    </div>
                </div>

                @if ($showFaces)
                    @php([$main, $second, $third] = $heroDoctors->all())
                    <div data-reveal data-immediate data-delay="0.2" data-y="24" aria-hidden="true" class="hidden lg:block">
                        <div class="relative mx-auto aspect-[4/3] w-full max-w-[32rem]">
                            <div class="absolute inset-x-[5%] bottom-[14%] top-[6%] rounded-[2.25rem] bg-brand-50"></div>

                            <div class="absolute right-[4%] top-0 aspect-[4/5] w-[52%] overflow-hidden rounded-[1.75rem] bg-brand-100 shadow-xl shadow-brand-900/15 ring-1 ring-slate-900/5">
                                <img src="{{ $main->photo_url }}" alt="" width="275" height="344" loading="eager" fetchpriority="high" decoding="async" referrerpolicy="no-referrer" class="h-full w-full object-cover object-top">
                                <div class="absolute inset-x-2.5 bottom-2.5 rounded-xl bg-white/95 px-3 py-2.5 shadow-sm">
                                    <p class="truncate text-sm font-semibold text-slate-900">{{ $main->name }}</p>
                                    <p class="mt-0.5 flex items-center justify-between gap-2 text-xs text-slate-600">
                                        <span class="truncate">{{ $main->specialty->name }}</span>
                                        <span class="inline-flex shrink-0 items-center gap-1 font-semibold text-slate-900"><x-lucide-star class="h-3.5 w-3.5 fill-accent-500 text-accent-500" />{{ ui_number($main->rating, 1) }}</span>
                                    </p>
                                </div>
                            </div>

                            <div class="absolute bottom-[14%] left-[3%] aspect-[4/5] w-[34%] overflow-hidden rounded-[1.5rem] border-4 border-white bg-brand-100 shadow-lg shadow-brand-900/10">
                                <img src="{{ $second->photo_url }}" alt="" width="180" height="225" loading="lazy" decoding="async" referrerpolicy="no-referrer" class="h-full w-full object-cover object-top">
                            </div>

                            <div class="absolute left-[9%] top-[3%] aspect-square w-[19%] overflow-hidden rounded-full border-4 border-white bg-brand-100 shadow-lg shadow-brand-900/10">
                                <img src="{{ $third->photo_url }}" alt="" width="108" height="108" loading="lazy" decoding="async" referrerpolicy="no-referrer" class="h-full w-full object-cover object-top">
                            </div>

                            <div class="absolute bottom-[6%] left-[22%] inline-flex items-center gap-2 rounded-full bg-white px-3.5 py-2 text-xs font-semibold text-slate-800 shadow-lg shadow-brand-900/10 ring-1 ring-slate-900/5">
                                <x-lucide-badge-check class="h-4 w-4 text-brand-700" />{{ $hero['assurances'][0] }}
                            </div>
                        </div>
                    </div>
                @endif
            </div>

            <div data-reveal data-immediate data-delay="0.34" data-y="24" class="relative z-30 hidden md:block {{ $showFaces ? 'lg:-mt-12' : '' }}">
                <x-doctor.search-form :areas="$areas" :specialties="$specialties" class="mx-auto mt-8 max-w-5xl text-left shadow-xl shadow-brand-900/10 sm:mt-10" />
            </div>

            <div data-reveal data-immediate data-delay="0.42" data-y="12">
                <div class="no-scrollbar -mx-4 mt-6 flex items-center gap-x-5 overflow-x-auto px-4 py-1 text-sm sm:mx-0 sm:flex-wrap sm:justify-center sm:overflow-visible sm:px-0">
                    <span class="shrink-0 whitespace-nowrap font-semibold text-slate-900">{{ $hero['popularSpecialties'] }}</span>
                    @foreach ($topSpecialties as $specialty)
                        <a href="{{ locale_route('specialties.show', ['specialty' => $specialty->slug]) }}" class="shrink-0 whitespace-nowrap py-1.5 text-slate-600 underline decoration-slate-300 underline-offset-4 transition-colors hover:text-brand-700 hover:decoration-brand-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600">{{ $specialty->name }}</a>
                    @endforeach
                </div>
                <ul class="mt-3 flex flex-wrap justify-start gap-x-6 gap-y-1.5 text-sm text-slate-500 sm:justify-center">
                    @foreach (collect($hero['assurances'])->slice($showFaces ? 1 : 0) as $item)
                        <li class="flex items-center gap-1.5">
                            <x-lucide-check class="h-4 w-4 shrink-0 text-brand-700" stroke-width="2.5" />
                            {{ $item }}
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </section>

    <x-landing.section id="specialties" :eyebrow="ui('home.specialties.eyebrow')" :title="ui('home.specialties.title')" :description="ui('home.specialties.description')" inline-action>
        <x-slot:action>
            <a href="{{ locale_route('specialties.index') }}" class="inline-flex min-h-11 items-center gap-1.5 whitespace-nowrap text-sm font-semibold text-brand-700 underline decoration-brand-300 underline-offset-4 hover:decoration-brand-700 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-brand-600 sm:gap-2">
                {{ ui('home.specialties.seeAll') }}
                <x-lucide-arrow-right class="h-4 w-4" />
            </a>
        </x-slot:action>

        <ul data-stagger class="grid grid-cols-3 gap-2 md:gap-4 lg:grid-cols-4 xl:grid-cols-6">
            @foreach (collect($specialties)->take(11) as $specialty)
                <li data-stagger-item @class(['max-md:hidden' => $loop->index >= 5])><x-landing.specialty-tile :specialty="$specialty" :index="$loop->index" /></li>
            @endforeach
            <li data-stagger-item>
                <a href="{{ locale_route('specialties.index') }}" class="group flex h-full flex-col items-center rounded-xl border border-slate-200 bg-white px-1.5 pb-3 pt-3.5 text-center transition-all duration-300 hover:border-brand-600 hover:shadow-lg hover:shadow-brand-900/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 md:rounded-2xl md:px-4 md:pb-6 md:pt-8 md:hover:-translate-y-1.5">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-100 text-slate-600 transition-all duration-300 group-hover:-rotate-3 group-hover:scale-105 group-hover:bg-brand-600 group-hover:text-white md:h-[4.5rem] md:w-[4.5rem] md:rounded-2xl">
                        <x-lucide-layout-grid class="h-5 w-5 md:h-8 md:w-8" stroke-width="1.75" />
                    </span>
                    <span class="mt-2 break-words text-xs font-semibold leading-snug text-slate-900 md:mt-5 md:text-base">{{ ui('home.specialties.viewAll') }}</span>
                    <span class="mt-auto hidden items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-center text-xs font-medium text-slate-600 md:mt-2 md:inline-flex">{{ ui_number(count($specialties)) }} {{ ui('home.specialties.total') }}</span>
                </a>
            </li>
        </ul>
    </x-landing.section>

    <x-landing.section :eyebrow="$near ? ui('home.featured.nearEyebrow') : ui('home.featured.eyebrow')" :title="$near ? ui('home.featured.nearTitle') : ui('home.featured.title')"  class="border-y border-slate-200">
        <x-slot:action>
            <a href="{{ locale_route('doctors.index') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-brand-700 underline decoration-brand-300 underline-offset-4 hover:decoration-brand-700 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-brand-600 max-sm:min-h-11">
                {{ ui('home.featured.seeAll', ['count' => ui_number($featured->total())]) }}
                <x-lucide-arrow-right class="h-4 w-4" />
            </a>
        </x-slot:action>

        <div data-stagger class="grid grid-cols-1 gap-4 sm:gap-5 lg:grid-cols-2">
            @foreach ($featured as $doctor)
                <div data-stagger-item class="h-full"><x-doctor.card :doctor="$doctor" /></div>
            @endforeach
        </div>
    </x-landing.section>

    @php($doctorsCopy = ui('home.forDoctors'))
    <section id="for-doctors" class="scroll-mt-24 border-b border-slate-200 py-12 sm:py-20 lg:py-24">
        <div class="mx-auto grid max-w-site grid-cols-1 gap-8 px-4 sm:gap-12 sm:px-6 lg:grid-cols-[1fr_1.5fr] lg:gap-20 lg:px-8">
            <div data-reveal class="lg:sticky lg:top-28 lg:self-start">
                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-brand-700">{{ $doctorsCopy['eyebrow'] }}</p>
                <h2 class="mt-3 font-display text-2xl font-bold leading-tight tracking-tight text-slate-900 sm:text-[2.6rem]">{{ $doctorsCopy['title'] }}</h2>
                <p class="mt-4 max-w-md text-base leading-7 text-slate-600">{{ $doctorsCopy['description'] }}</p>
                <div class="mt-6 grid grid-cols-2 gap-3 sm:mt-8 sm:flex sm:flex-wrap">
                    <x-ui.button :href="locale_route('register')" class="col-span-2 h-12 px-5 sm:col-auto sm:h-11">{{ $doctorsCopy['cta'] }}</x-ui.button>
                    <x-ui.button variant="secondary" :href="locale_route('login')" class="h-11 px-3 text-center max-sm:h-auto! max-sm:min-h-11 max-sm:py-2 sm:px-5">{{ $doctorsCopy['login'] }}</x-ui.button>
                    <x-ui.button variant="ghost" :href="locale_route('join')" class="h-11 border border-slate-200 px-3 text-center max-sm:h-auto! max-sm:min-h-11 max-sm:py-2 sm:border-0 sm:px-5">{{ __('site::join.nav.pricing') }}</x-ui.button>
                </div>
            </div>

            <dl data-stagger class="grid grid-cols-1 gap-x-10 sm:grid-cols-2">
                @foreach ($doctorsCopy['features'] as $index => $feature)
                    <div data-stagger-item class="min-w-0 border-t border-slate-200 py-5 sm:py-6">
                        <dt class="flex items-baseline gap-3">
                            <span class="font-display text-sm text-slate-400">{{ str_pad(ui_number($index + 1), 2, ui_number(0), STR_PAD_LEFT) }}</span>
                            <span class="min-w-0 break-words font-display text-lg font-bold text-slate-900 sm:text-xl">{{ $feature['title'] }}</span>
                        </dt>
                        <dd class="mt-2 pl-8 text-sm leading-6 text-slate-600">{{ $feature['description'] }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </section>

    <x-landing.section id="how-it-works" :eyebrow="ui('home.how.eyebrow')" :title="ui('home.how.title')" class="border-t border-slate-200">
        <ol data-stagger class="grid grid-cols-1 gap-8 sm:gap-10 md:grid-cols-3 md:gap-8">
            @foreach (ui('home.how.steps') as $index => $step)
                <li data-stagger-item class="border-t-2 border-brand-800 pt-5 sm:pt-6">
                    <span class="font-display text-4xl font-bold text-brand-600 sm:text-5xl">{{ str_pad(ui_number($index + 1), 2, ui_number(0), STR_PAD_LEFT) }}</span>
                    <h3 class="mt-3 break-words font-display text-xl font-bold text-slate-900 sm:mt-5 sm:text-2xl">{{ $step['title'] }}</h3>
                    <p class="mt-2 max-w-sm text-base leading-7 text-slate-600">{{ $step['description'] }}</p>
                </li>
            @endforeach
        </ol>
    </x-landing.section>

    @php($ai = ui('home.ai'))
    <section class="bg-brand-900">
        <div class="mx-auto grid max-w-site grid-cols-1 items-center gap-8 px-4 py-12 sm:gap-12 sm:px-6 sm:py-20 lg:grid-cols-2 lg:gap-20 lg:px-8 lg:py-24">
            <div data-reveal>
                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-brand-300">{{ $ai['eyebrow'] }}</p>
                <h2 class="mt-3 font-display text-2xl font-bold leading-tight tracking-tight text-white sm:text-[2.6rem]">{{ $ai['title'] }}</h2>
                <p class="mt-4 max-w-lg text-base leading-7 text-brand-100">{{ $ai['description'] }}</p>
                <a href="{{ locale_route('ai.assistant') }}" onclick="if (window.docoraAssistant) { event.preventDefault(); window.dispatchEvent(new CustomEvent('assistant-open')); }" class="mt-6 flex h-12 w-full items-center justify-center gap-2 rounded-md bg-white px-5 text-sm font-semibold text-brand-900 hover:bg-brand-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white sm:mt-8 sm:inline-flex sm:h-11 sm:w-auto">
                    {{ $ai['cta'] }}
                    <x-lucide-arrow-right class="h-4 w-4" />
                </a>
                <p class="mt-5 text-xs text-brand-300">{{ $ai['note'] }}</p>
            </div>
            <div data-reveal data-delay="0.15" class="min-w-0 rounded-lg border border-brand-700 bg-brand-950/40 p-4 sm:p-7">
                <p class="ml-auto w-fit max-w-[88%] break-words rounded-lg rounded-br-none bg-brand-700 px-4 py-3 text-sm leading-6 text-white">{{ $ai['sampleQuestion'] }}</p>
                <div class="mt-4 max-w-[96%] rounded-lg rounded-bl-none bg-white p-4 sm:max-w-[92%] sm:p-5">
                    <p class="text-[0.65rem] font-semibold uppercase tracking-[0.16em] text-slate-500">{{ $ai['suggested'] }}</p>
                    <p class="mt-1 break-words font-display text-xl font-bold text-slate-900 sm:text-2xl">{{ $ai['sampleSpecialty'] }}</p>
                    <p class="mt-2 text-sm leading-6 text-slate-600">{{ $ai['sampleAnswer'] }}</p>
                    <p class="mt-4 border-t border-slate-100 pt-3 text-sm font-semibold text-brand-700">{{ $ai['sampleFooter'] }}</p>
                </div>
            </div>
        </div>
    </section>

    @php($testimonials = ui('home.testimonials.items'))
    <x-landing.section :eyebrow="ui('home.testimonials.eyebrow')" :title="ui('home.testimonials.title')">
        <div class="grid grid-cols-1 gap-10 sm:gap-12 lg:grid-cols-[1.5fr_1fr] lg:gap-20">
            <div data-reveal>
                <figure>
                    <blockquote class="break-words font-display text-2xl font-bold leading-snug text-slate-900 sm:text-4xl sm:leading-snug">“{{ $testimonials[0]['quote'] }}”</blockquote>
                    <figcaption class="mt-6 text-sm text-slate-600 sm:mt-8"><span class="font-semibold text-slate-900">{{ $testimonials[0]['name'] }}</span> · {{ $testimonials[0]['detail'] }}</figcaption>
                </figure>
            </div>
            <div data-stagger class="space-y-6 sm:space-y-8">
                @foreach (array_slice($testimonials, 1) as $item)
                    <div data-stagger-item>
                        <figure class="border-l-2 border-brand-700 pl-4 sm:pl-6">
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
                    <summary class="flex min-h-14 cursor-pointer list-none items-center justify-between gap-4 py-4 font-display text-lg font-bold leading-snug text-slate-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 sm:gap-6 sm:py-5 sm:text-xl [&::-webkit-details-marker]:hidden">
                        {{ $item['question'] }}
                        <x-lucide-plus class="h-5 w-5 shrink-0 text-slate-400 transition-transform group-open:rotate-45" />
                    </summary>
                    <p class="max-w-2xl pb-5 text-base leading-7 text-slate-600 sm:pb-6">{{ $item['answer'] }}</p>
                </details>
            @endforeach
        </div>
    </x-landing.section>

    @php($cta = ui('home.cta'))
    <section class="bg-brand-800">
        <div class="mx-auto flex max-w-site flex-col gap-6 px-4 py-12 sm:gap-8 sm:px-6 sm:py-16 lg:flex-row lg:items-center lg:justify-between lg:px-8 lg:py-20">
            <h2 class="max-w-2xl font-display text-2xl font-bold leading-tight tracking-tight text-white sm:text-5xl sm:leading-tight">{{ $cta['title'] }} <span class="text-brand-200">{{ $cta['titleAccent'] }}</span></h2>
            <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap">
                <a href="{{ locale_route('doctors.index') }}" class="inline-flex min-h-12 items-center justify-center rounded-md bg-white px-6 py-2 text-center text-sm font-semibold text-brand-900 hover:bg-brand-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">{{ $cta['find'] }}</a>
                <a href="{{ locale_route('register') }}" class="inline-flex min-h-12 items-center justify-center rounded-md border border-brand-500 px-6 py-2 text-center text-sm font-semibold text-white hover:bg-brand-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">{{ $cta['doctor'] }}</a>
            </div>
        </div>
    </section>
    </div>
</x-layouts.public>
