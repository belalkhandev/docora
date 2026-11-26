@props(['doctor'])

@inject('locales', 'App\Modules\Locale\Services\LocaleService')
@php
    $nav = ui('doctorSite.nav');
    $profile = $doctor->url;
    $links = [
        [locale_route('doctors.index'), ui('header.findDoctors')],
        ["{$profile}#about", $nav['about']],
        ["{$profile}#services", $nav['services']],
        ["{$profile}#experience", $nav['experience']],
        ["{$profile}#chambers", $nav['chambers']],
        ...(! empty($doctor->faqs ?? []) ? [["{$profile}#faq", $nav['faq']]] : []),
        ["{$profile}#reviews", $nav['reviews']],
        [locale_route('doctors.blogs.index', ['doctor' => $doctor->slug]), $nav['articles']],
    ];
    $book = Route::has('doctors.book') ? locale_route('doctors.book', ['doctor' => $doctor->slug]) : $profile;
    $drawerItems = array_map(fn (array $link): array => ['href' => $link[0], 'label' => $link[1]], $links);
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
    @include('seo::head')
    <script>document.documentElement.classList.add('js')</script>
    <x-theme.init />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full">
    <x-impersonation-banner />
    <div data-scroll-progress aria-hidden="true" class="fixed inset-x-0 top-0 z-50 h-0.5 origin-left scale-x-0 bg-brand-600"></div>

    <div class="flex min-h-screen flex-col">
        <div class="bg-brand-900 text-brand-100">
            <div class="mx-auto flex h-10 max-w-site items-center justify-between gap-4 px-4 text-xs sm:px-6 lg:px-8">
                <p class="inline-flex items-center gap-2">
                    <x-lucide-phone class="h-3 w-3" />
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

        <header x-data="{ stuck: false }" x-init="stuck = window.scrollY > 0" @scroll.window.passive="stuck = window.scrollY > 0" :class="stuck ? 'border-slate-200 bg-paper/95 backdrop-blur' : 'border-transparent bg-transparent'" class="sticky top-0 z-30 border-b transition-colors duration-200">
            <div class="mx-auto flex h-16 max-w-site items-center justify-between gap-3 px-4 sm:px-6 lg:h-[5.25rem] lg:grid lg:grid-cols-[1fr_auto_1fr] lg:px-8">
                <div class="flex items-center justify-start">
                    <x-brand />
                </div>
                <nav class="hidden items-center justify-center gap-7 lg:flex">
                    @foreach ($links as [$href, $label])
                        <a href="{{ $href }}" class="text-base font-semibold text-slate-600 hover:text-slate-900">{{ $label }}</a>
                    @endforeach
                </nav>
                <div class="flex items-center justify-end gap-2 lg:gap-4">
                    @if ($switchUrl)
                        <a href="{{ $switchUrl }}" lang="{{ $other }}" rel="nofollow" aria-label="{{ ui('header.language') }}: {{ config("docora.locales.{$other}.name") }}" class="hidden rounded-md border border-slate-300 px-2 py-1 text-xs font-semibold text-slate-700 transition-colors hover:bg-slate-100 lg:inline-flex">{{ config("docora.locales.{$other}.short") }}</a>
                    @endif
                    @if ($doctor->accepts_appointments)
                        <x-ui.button :href="$book">
                            <span class="hidden sm:inline">{{ ui('common.makeAppointment') }}</span>
                            <span class="sm:hidden">{{ ui('common.book') }}</span>
                        </x-ui.button>
                    @endif
                    <button type="button" @click="$dispatch('drawer-open', { trigger: $el })" aria-haspopup="dialog" aria-label="{{ ui('header.menu') }}" class="inline-flex h-11 w-11 items-center justify-center rounded-md border border-slate-300 text-slate-700 transition-colors hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 lg:hidden">
                        <x-lucide-menu class="h-5 w-5" />
                    </button>
                </div>
            </div>
        </header>

        <x-layouts.partials.mobile-drawer :items="$drawerItems" breakpoint="lg" />

        <main class="flex-1">{{ $slot }}</main>

        <footer class="bg-brand-950 text-brand-200">
            <div class="mx-auto grid max-w-site gap-10 px-4 py-14 sm:px-6 lg:grid-cols-[1.2fr_2fr] lg:px-8">
                <div>
                    <p class="font-display text-2xl font-bold text-white">{{ $doctor->name }}</p>
                    <p class="mt-1 text-sm text-brand-300">{{ $doctor->specialty->name }} · {{ $doctor->degrees }}</p>
                    <p class="mt-4 text-xs text-brand-400">{{ ui('doctorSite.footer.bmdc') }} {{ $doctor->registration_number }}</p>
                </div>
                <ul class="grid gap-8 sm:grid-cols-2">
                    @foreach ($doctor->chambers as $chamber)
                        <li>
                            <p class="text-sm font-semibold text-white">{{ $chamber->name }}</p>
                            <p class="mt-2 flex items-start gap-2 text-sm text-brand-200">
                                <x-lucide-map-pin class="mt-0.5 h-4 w-4 shrink-0 text-brand-400" />
                                {{ $chamber->address }}, {{ $chamber->area?->name }}, {{ $chamber->area?->city }}
                            </p>
                            @if ($chamber->phone)
                                <a href="tel:{{ preg_replace('/\s+/', '', $chamber->phone) }}" class="mt-1.5 flex items-center gap-2 text-sm text-brand-200 hover:text-white">
                                    <x-lucide-phone class="h-4 w-4 shrink-0 text-brand-400" />
                                    {{ $chamber->phone }}
                                </a>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
            <div class="border-t border-brand-900">
                <div class="mx-auto flex max-w-site flex-col gap-2 px-4 py-5 text-xs text-brand-400 sm:flex-row sm:justify-between sm:px-6 lg:px-8">
                    <p>© {{ date('Y') }} {{ $doctor->name }}. {{ ui('doctorSite.footer.hosted') }} <a href="{{ locale_route('home') }}" class="font-semibold text-brand-200 hover:text-white">{{ config('docora.site.name') }}</a>.</p>
                    <p>{{ ui('doctorSite.footer.disclaimer') }}</p>
                </div>
            </div>
        </footer>
    </div>
</body>
</html>
