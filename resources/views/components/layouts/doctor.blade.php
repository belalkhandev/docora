@props(['doctor'])

@inject('locales', 'App\Modules\Locale\Services\LocaleService')
@php
    $nav = ui('doctorSite.nav');
    $profile = $doctor->url;
    $links = [
        ["{$profile}#services", $nav['services']],
        ["{$profile}#experience", $nav['experience']],
        ["{$profile}#chambers", $nav['chambers']],
        ["{$profile}#about", $nav['about']],
        ["{$profile}#reviews", $nav['reviews']],
        [locale_route('doctors.blogs.index', ['doctor' => $doctor->slug]), $nav['articles']],
    ];
    $book = Route::has('doctors.book') ? locale_route('doctors.book', ['doctor' => $doctor->slug]) : $profile;
    $other = $locales->other();
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" class="h-full antialiased">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <x-favicon />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @include('seo::head')
    <script>document.documentElement.classList.add('js')</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full">
    <div data-scroll-progress aria-hidden="true" class="fixed inset-x-0 top-0 z-50 h-0.5 origin-left scale-x-0 bg-brand-600"></div>

    <div class="flex min-h-screen flex-col">
        <header x-data="{ stuck: false }" x-init="stuck = window.scrollY > 0" @scroll.window.passive="stuck = window.scrollY > 0" :class="stuck ? 'border-slate-200 bg-white/95 backdrop-blur' : 'border-transparent bg-transparent'" class="sticky top-0 z-30 border-b transition-colors duration-200">
            <div class="mx-auto flex h-[5.25rem] max-w-site items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
                <x-brand />
                <nav class="hidden items-center gap-8 lg:flex">
                    @foreach ($links as [$href, $label])
                        <a href="{{ $href }}" class="text-sm font-medium text-slate-600 hover:text-brand-700">{{ $label }}</a>
                    @endforeach
                </nav>
                <div class="flex items-center gap-3">
                    <x-ui.button :href="$book" class="h-11 px-5">
                        <x-lucide-calendar-days class="h-4 w-4" />
                        <span class="hidden sm:inline">{{ ui('common.makeAppointment') }}</span>
                        <span class="sm:hidden">{{ ui('common.book') }}</span>
                    </x-ui.button>
                </div>
            </div>
            <nav class="flex gap-6 overflow-x-auto border-t border-slate-100 px-4 py-2.5 lg:hidden">
                @foreach ($links as [$href, $label])
                    <a href="{{ $href }}" class="whitespace-nowrap text-sm font-medium text-slate-600">{{ $label }}</a>
                @endforeach
            </nav>
        </header>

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
                    @if ($other)
                        <a href="{{ $locales->switchUrl($other) }}" rel="nofollow" lang="{{ $other }}" aria-label="{{ ui('header.language') }}: {{ config("docora.locales.{$other}.name") }}" class="rounded-md border border-brand-700 px-3 py-1.5 text-xs font-semibold text-brand-100 transition-colors hover:bg-brand-800">{{ strtoupper($other) }}</a>
                    @endif
                </div>
            </div>
        </footer>
    </div>
</body>
</html>
