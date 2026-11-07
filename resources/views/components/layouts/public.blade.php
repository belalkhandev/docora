@inject('locales', 'App\Modules\Locale\Services\LocaleService')
@php
    $home = locale_route('home');
    $links = [
        [locale_route('doctors.index'), ui('header.findDoctors')],
        [locale_route('hospitals.index'), ui('header.hospitals')],
        ["{$home}#specialties", ui('header.specialties')],
        [locale_route('ai.assistant'), ui('header.aiAssistant')],
        ["{$home}#for-doctors", ui('header.forDoctors')],
    ];
    $alternates = collect($locales->alternates(request()))->except('x-default');
    $other = $alternates->except(app()->getLocale())->keys()->first();
    $switchUrl = $other ? $alternates[$other].(str_contains($alternates[$other], '?') ? '&' : '?').'lang='.$other : null;
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" class="h-full antialiased">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @include('seo::head')
    <script>document.documentElement.classList.add('js')</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full">
    <div class="flex min-h-screen flex-col">
        <div class="bg-brand-900 text-brand-100">
            <div class="mx-auto flex h-10 max-w-site items-center justify-between gap-4 px-4 text-xs sm:px-6 lg:px-8">
                <p class="inline-flex items-center gap-2">
                    <x-lucide-phone class="h-3 w-3" />
                    {{ ui('header.emergency') }} <span class="font-semibold text-white">{{ ui_number(999) }}</span>
                </p>
                <div class="flex items-center gap-5">
                    <a href="{{ locale_route('register') }}" class="hidden hover:text-white md:block">{{ ui('header.listPractice') }}</a>
                </div>
            </div>
        </div>

        <header class="sticky top-0 z-30 border-b border-slate-200 bg-paper/95 backdrop-blur">
            <div class="mx-auto flex h-16 max-w-site items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
                <div class="flex items-center gap-10">
                    <x-brand />
                    <nav class="hidden items-center gap-7 md:flex">
                        @foreach ($links as [$href, $label])
                            <a href="{{ $href }}" class="text-sm font-medium text-slate-600 hover:text-slate-900">{{ $label }}</a>
                        @endforeach
                    </nav>
                </div>
                <div class="flex items-center gap-5">
                    @if ($switchUrl)
                        <a href="{{ $switchUrl }}" hreflang="{{ $other }}" lang="{{ $other }}" aria-label="{{ ui('header.language') }}: {{ config("docora.locales.{$other}.name") }}" class="rounded-md border border-slate-300 px-2 py-1 text-xs font-semibold text-slate-700 transition-colors hover:bg-slate-100">{{ config("docora.locales.{$other}.short") }}</a>
                    @endif
                    @auth
                        <a href="{{ auth()->user()->role->homePath() }}" class="text-sm font-medium text-slate-700 hover:text-slate-900">{{ auth()->user()->name }}</a>
                    @else
                        <a href="{{ locale_route('login') }}" class="text-sm font-medium text-slate-700 hover:text-slate-900">{{ ui('header.doctorLogin') }}</a>
                    @endauth
                    <span class="hidden sm:block">
                        <x-ui.button :href="locale_route('doctors.index')">{{ ui('header.bookVisit') }}</x-ui.button>
                    </span>
                </div>
            </div>
            <nav class="flex gap-6 overflow-x-auto border-t border-slate-200 px-4 py-2.5 md:hidden">
                @foreach ($links as [$href, $label])
                    <a href="{{ $href }}" class="whitespace-nowrap text-sm font-medium text-slate-600">{{ $label }}</a>
                @endforeach
            </nav>
        </header>

        <main class="flex-1">{{ $slot }}</main>

        @php
            $columns = [
                [ui('footer.patients'), [
                    [locale_route('doctors.index'), ui('footer.findDoctor')],
                    [locale_route('hospitals.index'), ui('footer.browseHospitals')],
                    ["{$home}#specialties", ui('footer.browseSpecialties')],
                    ["{$home}#areas", ui('footer.browseAreas')],
                    [locale_route('ai.assistant'), ui('footer.aiAssistant')],
                ]],
                [ui('footer.doctors'), [
                    [locale_route('register'), ui('footer.listPractice')],
                    [locale_route('login'), ui('footer.doctorLogin')],
                    ["{$home}#for-doctors", ui('footer.whatYouGet')],
                ]],
                [ui('footer.help'), [
                    ["{$home}#how-it-works", ui('footer.howBookingWorks')],
                    ["{$home}#faq", ui('footer.questions')],
                ]],
            ];
        @endphp
        <footer class="bg-brand-950 text-brand-200">
            <div class="mx-auto grid max-w-site gap-10 px-4 py-14 sm:px-6 md:grid-cols-[1.6fr_1fr_1fr_1fr] lg:px-8">
                <div>
                    <x-brand tone="light" />
                    <p class="mt-5 max-w-xs text-sm leading-6 text-brand-300">{{ ui('footer.description') }}</p>
                </div>
                @foreach ($columns as [$title, $items])
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.14em] text-brand-400">{{ $title }}</p>
                        <ul class="mt-4 space-y-3">
                            @foreach ($items as [$href, $label])
                                <li><a href="{{ $href }}" class="text-sm text-brand-100 hover:text-white">{{ $label }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
            <div class="border-t border-brand-900">
                <div class="mx-auto flex max-w-site flex-col gap-2 px-4 py-5 text-xs text-brand-400 sm:flex-row sm:justify-between sm:px-6 lg:px-8">
                    <p>© {{ str_replace(',', '', ui_number((int) date('Y'))) }} {{ config('docora.site.name') }}. {{ ui('footer.rights') }}</p>
                    <p>{{ ui('footer.disclaimer') }}</p>
                    @if ($other)
                        <a href="{{ $switchUrl }}" hreflang="{{ $other }}" aria-label="{{ ui('header.language') }}: {{ config("docora.locales.{$other}.name") }}" class="rounded-md border border-brand-700 px-3 py-1.5 text-xs font-semibold text-brand-100 transition-colors hover:bg-brand-800">{{ strtoupper($other) }}</a>
                    @endif
                </div>
            </div>
        </footer>
    </div>
</body>
</html>
