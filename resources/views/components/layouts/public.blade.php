@props(['seo' => true])
@inject('locales', 'App\Modules\Locale\Services\LocaleService')
@inject('catalog', 'App\Modules\Catalog\Services\CatalogService')
@php
    $home = locale_route('home');
    $links = [
        [locale_route('doctors.index'), ui('header.findDoctors'), 'specialists'],
        [locale_route('hospitals.index'), ui('header.hospitals')],
        [locale_route('organizations.apply'), ui('header.organizations')],
        [locale_route('blog.index'), ui('header.blog')],
        [null, ui('register.menu'), 'register'],
    ];
    // Registration menu: every way to join. The organization links open the apply form with that type already selected.
    $registerItems = collect([
        'doctor' => ['href' => locale_route('join'), 'icon' => 'stethoscope'],
        'hospital' => ['href' => locale_route('organizations.apply', ['type' => 'hospital']), 'icon' => 'hospital'],
        'clinic' => ['href' => locale_route('organizations.apply', ['type' => 'clinic']), 'icon' => 'house-plus'],
        'diagnostic' => ['href' => locale_route('organizations.apply', ['type' => 'diagnostic']), 'icon' => 'microscope'],
        'pharma' => ['href' => locale_route('organizations.apply', ['type' => 'pharma']), 'icon' => 'pill'],
        'other' => ['href' => locale_route('organizations.apply', ['type' => 'other']), 'icon' => 'building-2'],
        'patient' => ['href' => url('/patient/login'), 'icon' => 'user-round'],
    ])->map(fn (array $item, string $key): array => [...$item, 'title' => ui("register.{$key}.title"), 'hint' => ui("register.{$key}.hint")]);
    $registerGroups = [
        [null, $registerItems->only(['doctor'])],
        [ui('register.organizations'), $registerItems->only(['hospital', 'clinic', 'diagnostic', 'pharma', 'other'])],
        [null, $registerItems->only(['patient'])],
    ];
    $common = ['medicine', 'cardiology', 'gynecology', 'orthopedics', 'dermatology', 'pediatrics', 'neurology', 'ent', 'gastroenterology', 'ophthalmology', 'psychiatry', 'endocrinology', 'urology', 'surgery', 'pulmonology', 'nephrology', 'oncology', 'dentistry'];
    $bySlug = collect($catalog->specialties())->keyBy('slug');
    $menuSpecialties = collect($common)->map(fn (string $slug) => $bySlug->get($slug))->filter();
    $searchAreas = $catalog->areas();
    $searchSpecialties = $catalog->specialties();
    $drawerItems = collect($links)->map(fn (array $link): array => match ($link[2] ?? null) {
        'specialists' => [
            'href' => $link[0],
            'label' => $link[1],
            'children' => $menuSpecialties->map(fn ($specialty): array => ['href' => locale_route('specialties.show', $specialty->slug), 'label' => $specialty->name])->values()->all(),
            'footer' => ['href' => locale_route('specialties.index'), 'label' => ui('header.allSpecialties')],
        ],
        'services' => [
            'href' => $link[0],
            'label' => $link[1],
            'children' => collect(config('docora.services'))->map(fn (array $service, string $slug): array => ['href' => locale_route('services.show', $slug), 'label' => ui("services.{$slug}.title"), 'icon' => $service['icon']])->values()->all(),
        ],
        'register' => [
            'href' => null,
            'label' => $link[1],
            'columns' => 1,
            'children' => $registerItems->map(fn (array $item): array => ['href' => $item['href'], 'label' => $item['title'], 'icon' => $item['icon']])->values()->all(),
        ],
        default => ['href' => $link[0], 'label' => $link[1]],
    })->all();
    $other = $locales->other();
    $switchUrl = $other ? $locales->switchUrl($other) : null;
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" class="theme-auto h-full antialiased">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <x-favicon />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @if ($seo)
        @include('seo::head')
    @endif
    <script>document.documentElement.classList.add('js')</script>
    <x-theme.init />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    {{ $head ?? '' }}
</head>
<body class="min-h-full">
    <x-impersonation-banner />
    <div class="flex min-h-screen flex-col">
        <div class="bg-brand-900 text-brand-100">
            <div class="mx-auto flex h-10 max-w-site items-center justify-between gap-4 px-4 text-xs sm:px-6 lg:px-8">
                <p class="inline-flex min-w-0 items-center gap-2">
                    <x-lucide-phone class="h-3 w-3 shrink-0" />
                    {{ ui('header.emergency') }} <span class="font-semibold text-white">{{ ui_number(999) }}</span>
                </p>
                <div class="flex items-center gap-3">
                    <x-theme.switch />
                    <span class="hidden md:inline">{{ ui('header.areYouDoctor') }}</span>
                    <a href="{{ locale_route('join') }}" class="hidden font-semibold text-white hover:underline md:inline">{{ ui('header.listPractice') }}</a>
                    <span class="hidden text-brand-300 md:inline" aria-hidden="true">|</span>
                    @if (session()->has(\App\Modules\Portal\Http\Middleware\EnsurePatientSession::KEY))
                        <a href="{{ url('/patient') }}" class="hidden font-semibold text-white hover:underline md:inline">{{ ui('header.myHealth') }}</a>
                    @else
                        <a href="{{ url('/patient/login') }}" class="hidden font-semibold text-white hover:underline md:inline">{{ ui('header.loginAsPatient') }}</a>
                    @endif
                    <span class="hidden text-brand-300 md:inline" aria-hidden="true">|</span>
                    @auth
                        <a href="{{ auth()->user()->role->homePath() }}" class="hidden font-semibold text-white hover:underline md:inline">{{ auth()->user()->name }}</a>
                    @else
                        <a href="{{ locale_route('login') }}" class="hidden font-semibold text-white hover:underline md:inline">{{ ui('header.loginAsDoctor') }}</a>
                    @endauth
                </div>
            </div>
        </div>

        <header x-data="{ stuck: false }" x-init="stuck = window.scrollY > 0" @scroll.window.passive="stuck = window.scrollY > 0" :class="stuck ? '!border-slate-200 bg-paper/95 backdrop-blur' : 'border-transparent bg-transparent'" class="sticky top-0 z-50 border-b border-transparent transition-colors duration-200">
            <div class="mx-auto flex h-16 max-w-site items-center justify-between gap-4 px-4 sm:px-6 md:grid md:h-[5.25rem] md:grid-cols-[1fr_auto_1fr] lg:px-8">
                <div class="flex items-center justify-start">
                    <x-brand />
                </div>
                <nav class="hidden items-center justify-center gap-4 whitespace-nowrap md:flex lg:gap-7">
                    @foreach ($links as $link)
                        @if (($link[2] ?? null) === 'specialists')
                            <div class="group relative">
                                <a href="{{ $link[0] }}" class="inline-flex items-center gap-1 text-sm font-medium lg:text-base text-slate-600 hover:text-slate-900">
                                    {{ $link[1] }}
                                    <x-lucide-chevron-down class="h-4 w-4 transition-transform group-hover:rotate-180 group-focus-within:rotate-180" />
                                </a>
                                <div class="invisible absolute left-1/2 top-full z-40 w-[32rem] -translate-x-1/2 pt-3 opacity-0 transition-opacity group-focus-within:visible group-focus-within:opacity-100 group-hover:visible group-hover:opacity-100">
                                    <div class="rounded-xl border border-slate-200 bg-white p-3 shadow-lg">
                                        <ul class="grid grid-cols-2 gap-x-3">
                                            @foreach ($menuSpecialties as $specialty)
                                                <li><a href="{{ locale_route('specialties.show', $specialty->slug) }}" class="block rounded-md px-3 py-2 text-sm font-medium text-slate-700 hover:bg-brand-50 hover:text-brand-700">{{ $specialty->name }}</a></li>
                                            @endforeach
                                        </ul>
                                        <a href="{{ locale_route('specialties.index') }}" class="mt-2 block border-t border-slate-100 px-3 pt-3 text-sm font-semibold text-brand-700 hover:text-brand-800">{{ ui('header.allSpecialties') }}</a>
                                    </div>
                                </div>
                            </div>
                        @elseif (($link[2] ?? null) === 'services')
                            <div class="group relative">
                                <button type="button" class="inline-flex items-center gap-1 text-sm font-medium lg:text-base text-slate-600 hover:text-slate-900">
                                    {{ $link[1] }}
                                    <x-lucide-chevron-down class="h-4 w-4 transition-transform group-hover:rotate-180 group-focus-within:rotate-180" />
                                </button>
                                <div class="invisible absolute left-1/2 top-full z-40 w-56 -translate-x-1/2 pt-3 opacity-0 transition-opacity group-focus-within:visible group-focus-within:opacity-100 group-hover:visible group-hover:opacity-100">
                                    <ul class="rounded-xl border border-slate-200 bg-white p-2 shadow-lg">
                                        @foreach (config('docora.services') as $slug => $service)
                                            <li><a href="{{ locale_route('services.show', $slug) }}" class="flex items-center gap-3 rounded-md px-3 py-2 text-sm font-medium text-slate-700 hover:bg-brand-50 hover:text-brand-700"><x-dynamic-component :component="'lucide-'.$service['icon']" class="h-4 w-4" />{{ ui("services.{$slug}.title") }}</a></li>
                                        @endforeach
                                    </ul>
                                </div>
                            </div>
                        @elseif (($link[2] ?? null) === 'register')
                            <div x-data="{ open: false }" @keydown.escape="if (open) { open = false; $refs.trigger.focus() }" @click.outside="open = false" @focusout="if (open && ! $el.contains($event.relatedTarget)) open = false" class="relative">
                                <button x-ref="trigger" type="button" @click="open = ! open" :aria-expanded="open" aria-controls="register-menu" class="inline-flex items-center gap-1 rounded-md text-sm font-medium lg:text-base text-slate-600 hover:text-slate-900 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-brand-600">
                                    {{ $link[1] }}
                                    <x-lucide-chevron-down class="h-4 w-4 transition-transform duration-150" ::class="open && 'rotate-180'" />
                                </button>
                                <div id="register-menu" x-show="open" x-cloak x-transition.opacity.duration.150ms class="absolute right-0 top-full z-40 w-[23rem] pt-3">
                                    <div tabindex="-1" class="rounded-xl border border-slate-200 bg-white p-2 shadow-lg focus:outline-none">
                                        @foreach ($registerGroups as [$groupLabel, $groupItems])
                                            @unless ($loop->first)
                                                <div class="my-2 border-t border-slate-100"></div>
                                            @endunless
                                            @if ($groupLabel)
                                                <p class="px-3 pb-1 pt-2 text-xs font-semibold uppercase tracking-[0.12em] text-slate-500">{{ $groupLabel }}</p>
                                            @endif
                                            <ul>
                                                @foreach ($groupItems as $item)
                                                    <li>
                                                        <a href="{{ $item['href'] }}" class="group flex items-start gap-3 rounded-lg px-3 py-2.5 hover:bg-brand-50 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-brand-600">
                                                            <span class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-md bg-brand-50 text-brand-700 group-hover:bg-white">
                                                                <x-dynamic-component :component="'lucide-'.$item['icon']" class="h-[18px] w-[18px]" />
                                                            </span>
                                                            <span class="min-w-0">
                                                                <span class="block text-sm font-semibold text-slate-900">{{ $item['title'] }}</span>
                                                                <span class="mt-0.5 block text-xs leading-5 text-slate-500">{{ $item['hint'] }}</span>
                                                            </span>
                                                        </a>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        @else
                            <a href="{{ $link[0] }}" class="text-sm font-medium lg:text-base text-slate-600 hover:text-slate-900">{{ $link[1] }}</a>
                        @endif
                    @endforeach
                </nav>
                <div class="flex items-center justify-end gap-2 md:gap-4">
                    @if ($switchUrl)
                        <a href="{{ $switchUrl }}" lang="{{ $other }}" rel="nofollow" aria-label="{{ ui('header.language') }}: {{ config("docora.locales.{$other}.name") }}" class="hidden rounded-md border border-slate-300 px-2 py-1 text-xs font-semibold text-slate-700 transition-colors hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 md:inline-flex">{{ config("docora.locales.{$other}.short") }}</a>
                    @endif
                    <span class="hidden whitespace-nowrap lg:block">
                        <x-ui.button :href="locale_route('doctors.index')">{{ ui('header.bookVisit') }}</x-ui.button>
                    </span>
                    <button type="button" @click="$dispatch('search-open', { trigger: $el })" aria-haspopup="dialog" aria-label="{{ ui('search.button') }}" class="inline-flex h-11 w-11 items-center justify-center rounded-md text-slate-700 transition-colors hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 md:hidden">
                        <x-lucide-search class="h-5 w-5" />
                    </button>
                    <button type="button" @click="$dispatch('drawer-open', { trigger: $el })" aria-haspopup="dialog" aria-label="{{ ui('header.menu') }}" class="inline-flex h-11 w-11 items-center justify-center rounded-md border border-slate-300 text-slate-700 transition-colors hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 md:hidden">
                        <x-lucide-menu class="h-5 w-5" />
                    </button>
                </div>
            </div>
        </header>

        <x-layouts.partials.mobile-drawer :items="$drawerItems" breakpoint="md" :book-href="locale_route('doctors.index')" :book-label="ui('header.bookVisit')" />
        <x-layouts.partials.search-sheet :areas="$searchAreas" :specialties="$searchSpecialties" />

        <main class="flex-1">{{ $slot }}</main>

        @php
            $columns = [
                [ui('footer.patients'), [
                    [locale_route('doctors.index'), ui('footer.findDoctor')],
                    [locale_route('hospitals.index'), ui('footer.browseHospitals')],
                    [locale_route('specialties.index'), ui('footer.browseSpecialties')],
                    ["{$home}#areas", ui('footer.browseAreas')],
                    [locale_route('ai.assistant'), ui('footer.aiAssistant')],
                    [url('/patient/login'), ui('footer.patientLogin')],
                ]],
                [ui('footer.doctors'), [
                    [locale_route('join'), ui('footer.listPractice')],
                    [locale_route('login'), ui('footer.doctorLogin')],
                    ["{$home}#for-doctors", ui('footer.whatYouGet')],
                ]],
                [ui('footer.help'), [
                    ["{$home}#how-it-works", ui('footer.howBookingWorks')],
                    ["{$home}#faq", ui('footer.questions')],
                    [locale_route('organizations.apply'), ui('footer.forOrganizations')],
                    [locale_route('contact'), ui('footer.contact')],
                    [locale_route('privacy'), ui('footer.privacy')],
                    [locale_route('refund'), ui('footer.refund')],
                ]],
            ];
        @endphp
        <footer class="bg-brand-950 text-brand-200">
            <div class="mx-auto grid max-w-site grid-cols-2 gap-x-6 gap-y-10 px-4 py-12 sm:px-6 sm:py-14 md:grid-cols-[1.6fr_1fr_1fr_1fr] md:gap-x-10 lg:px-8">
                <div class="col-span-2 md:col-span-1">
                    <x-brand tone="light" />
                    <p class="mt-5 max-w-xs text-sm leading-6 text-brand-300">{{ ui('footer.description') }}</p>
                    <address class="mt-5 space-y-2 text-sm not-italic text-brand-100">
                        <a href="tel:{{ config('docora.site.support_phone') }}" class="flex items-center gap-2 hover:text-white"><x-lucide-phone class="h-4 w-4 shrink-0 text-brand-400" />{{ config('docora.site.support_phone') }}</a>
                        <a href="mailto:{{ config('docora.site.support_email') }}" class="flex items-center gap-2 hover:text-white"><x-lucide-mail class="h-4 w-4 shrink-0 text-brand-400" />{{ config('docora.site.support_email') }}</a>
                        @if (config('docora.site.address'))
                            <p class="flex items-start gap-2"><x-lucide-map-pin class="mt-0.5 h-4 w-4 shrink-0 text-brand-400" />{{ config('docora.site.address') }}</p>
                        @endif
                    </address>
                </div>
                @foreach ($columns as [$title, $items])
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.14em] text-brand-400">{{ $title }}</p>
                        <ul class="mt-3 space-y-1 md:mt-4 md:space-y-3">
                            @foreach ($items as [$href, $label])
                                <li><a href="{{ $href }}" class="inline-block py-1.5 text-sm text-brand-100 hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white md:py-0">{{ $label }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
            <div class="mx-auto max-w-site px-4 pb-8 sm:px-6 lg:px-8">
                <picture>
                    <source media="(min-width: 768px)" srcset="{{ asset('images/eps/footer-desktop.png') }}" width="2400" height="123">
                    <img src="{{ asset('images/eps/footer-mobile.png') }}" alt="{{ ui('footer.payWith') }}" width="1200" height="215" loading="lazy" class="h-auto w-full">
                </picture>
            </div>
            <div class="border-t border-brand-900">
                <div class="mx-auto flex max-w-site flex-col gap-2 px-4 pb-20 pt-5 text-xs text-brand-400 sm:flex-row sm:justify-between sm:px-6 sm:pb-5 lg:px-8">
                    <p>© {{ str_replace(',', '', ui_number((int) date('Y'))) }} {{ config('docora.site.name') }}. {{ ui('footer.rights') }}</p>
                    <p>{{ ui('footer.disclaimer') }}</p>
                </div>
            </div>
        </footer>
    </div>
    <x-assistant.widget />
</body>
</html>
