@props(['title' => 'Admin'])

@php
    $items = [
        ['admin.index', 'Overview', 'layout-dashboard', true],
        ['admin.doctors.index', 'Doctors', 'users', false],
        ['admin.hospitals.index', 'Hospitals', 'hospital', false],
        ['admin.specialties.index', 'Specialties', 'tags', false],
        ['admin.reviews.index', 'Reviews', 'star', false],
        ['admin.articles.index', 'Articles', 'file-text', false],
        ['admin.users.index', 'Users', 'users-round', false],
        ['admin.sms.index', 'SMS log', 'message-square-text', false],
    ];
    $active = fn (string $route, bool $exact) => request()->routeIs($exact ? $route : str_replace('.index', '.*', $route));
    $itemBase = 'flex items-center rounded-lg text-sm font-medium transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600';
@endphp

<!DOCTYPE html>
<html lang="en" class="h-full antialiased">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} · Admin · {{ config('docora.site.name') }}</title>
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" href="/favicon.ico">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full">
<div
    x-data="{
        sidebar: localStorage.getItem('panel-sidebar') || 'open',
        theme: localStorage.getItem('panel-theme') || 'light',
        mobile: false,
        account: false,
        setSidebar(value) { this.sidebar = value; localStorage.setItem('panel-sidebar', value) },
        setTheme(value) { this.theme = value; localStorage.setItem('panel-theme', value) },
        get collapsed() { return this.sidebar === 'collapsed' },
    }"
    :class="{ 'theme-dark': theme === 'dark' }"
    class="min-h-screen bg-slate-50 text-slate-900"
>
    <aside
        class="fixed inset-y-0 left-0 z-40 hidden flex-col border-r border-slate-200 bg-white transition-[width] duration-200 lg:flex"
        :class="collapsed ? 'w-[100px]' : 'w-64'"
    >
        <div class="flex h-16 shrink-0 items-center" :class="collapsed ? 'justify-center' : 'px-5'">
            <a href="{{ route('admin.doctors.index') }}" aria-label="{{ config('docora.site.name') }}" class="inline-flex items-center gap-2.5">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-md bg-brand-600 text-white"><x-lucide-plus class="h-5 w-5" stroke-width="2.75" /></span>
                <span x-show="!collapsed" class="font-display text-[1.35rem] font-bold leading-none tracking-tight text-slate-900">{{ config('docora.site.name') }}</span>
            </a>
        </div>
        <p x-show="!collapsed" class="px-6 pb-2 pt-3 text-xs font-semibold uppercase tracking-wider text-slate-400">Administration</p>
        <div class="flex-1 overflow-y-auto pb-6" :class="collapsed && 'pt-3'">
            <nav class="flex flex-col gap-1" :class="collapsed ? 'px-0' : 'px-3'">
                @foreach ($items as [$route, $label, $icon, $exact])
                    <a href="{{ route($route) }}" title="{{ $label }}" aria-label="{{ $label }}" @if ($active($route, $exact)) aria-current="page" @endif
                       class="{{ $itemBase }} {{ $active($route, $exact) ? 'bg-brand-50 text-brand-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                       :class="collapsed ? 'h-12 w-12 justify-center mx-auto' : 'gap-3 px-3 py-2.5'">
                        <x-dynamic-component :component="'lucide-'.$icon" class="h-5 w-5 shrink-0" />
                        <span x-show="!collapsed">{{ $label }}</span>
                    </a>
                @endforeach
            </nav>
        </div>
        <div class="border-t border-slate-200 px-3 pt-3">
            <button type="button" @click="setSidebar(collapsed ? 'open' : 'collapsed')" :aria-pressed="collapsed" :aria-label="collapsed ? 'Expand sidebar' : 'Collapse sidebar'"
                    class="flex items-center rounded-lg text-sm font-medium text-slate-600 transition-colors hover:bg-slate-100 hover:text-slate-900"
                    :class="collapsed ? 'mx-auto h-10 w-10 justify-center' : 'w-full gap-3 px-3 py-2.5'">
                <x-lucide-chevrons-right x-show="collapsed" class="h-5 w-5" />
                <x-lucide-chevrons-left x-show="!collapsed" class="h-5 w-5" />
                <span x-show="!collapsed">Collapse</span>
            </button>
        </div>
        @include('components.admin.account')
    </aside>

    <div x-show="mobile" x-cloak class="fixed inset-0 z-50 lg:hidden">
        <button type="button" aria-label="Close menu" @click="mobile = false" class="absolute inset-0 bg-black/40"></button>
        <aside class="relative flex h-full w-72 max-w-[85%] flex-col border-r border-slate-200 bg-white">
            <div class="flex h-16 items-center justify-between px-5">
                <x-brand :href="route('admin.doctors.index')" />
                <button type="button" aria-label="Close menu" @click="mobile = false" class="flex h-10 w-10 items-center justify-center rounded-lg text-slate-600 hover:bg-slate-100 hover:text-slate-900"><x-lucide-x class="h-5 w-5" /></button>
            </div>
            <nav class="flex flex-1 flex-col gap-1 overflow-y-auto px-3 pb-6">
                @foreach ($items as [$route, $label, $icon, $exact])
                    <a href="{{ route($route) }}" class="{{ $itemBase }} gap-3 px-3 py-2.5 {{ $active($route, $exact) ? 'bg-brand-50 text-brand-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                        <x-dynamic-component :component="'lucide-'.$icon" class="h-5 w-5 shrink-0" />
                        {{ $label }}
                    </a>
                @endforeach
            </nav>
        </aside>
    </div>

    <div class="transition-[padding] duration-200" :class="collapsed ? 'lg:pl-[100px]' : 'lg:pl-64'">
        <header class="sticky top-0 z-30 flex h-16 items-center justify-between gap-3 border-b border-slate-200 bg-white px-6">
            <div class="flex min-w-0 items-center gap-2">
                <button type="button" aria-label="Open menu" @click="mobile = true" class="flex h-10 w-10 items-center justify-center rounded-lg text-slate-600 hover:bg-slate-100 hover:text-slate-900 lg:hidden"><x-lucide-menu class="h-5 w-5" /></button>
                <div class="flex min-w-0 items-center gap-6">
                    <h1 class="truncate font-display text-base font-bold tracking-tight text-slate-900">{{ $title }}</h1>
                </div>
            </div>
            <div class="flex shrink-0 items-center gap-2">{{ $actions ?? '' }}</div>
        </header>
        <main class="w-full p-6">
            @if (session('status'))
                <p class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800">{{ session('status') }}</p>
            @endif
            @if ($errors->any())
                <p class="mb-4 rounded-lg border border-rose-200 bg-rose-50 p-3 text-sm text-rose-800">{{ $errors->first() }}</p>
            @endif

            <div class="space-y-5">{{ $slot }}</div>
        </main>
    </div>
</div>
</body>
</html>
