@props(['width' => 'max-w-md'])

@php
    $highlights = [
        ['globe', 'A public profile page patients can find by area'],
        ['calendar-days', 'Online appointments for every chamber'],
        ['users-round', 'Assistant access to manage your serial list'],
    ];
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
    <div class="grid min-h-screen lg:grid-cols-[1fr_1.1fr]">
        <aside class="hidden flex-col justify-between bg-brand-900 p-12 text-white lg:flex">
            <x-brand tone="light" />
            <div>
                <h2 class="font-display text-4xl font-bold leading-tight tracking-tight">Your practice, organised in one place.</h2>
                <ul class="mt-8 space-y-4">
                    @foreach ($highlights as [$icon, $label])
                        <li class="flex items-center gap-3 text-sm text-brand-50">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-md bg-white/10"><x-dynamic-component :component="'lucide-'.$icon" class="h-4 w-4" /></span>
                            {{ $label }}
                        </li>
                    @endforeach
                </ul>
            </div>
            <p class="text-xs text-brand-200">Built for doctors and their chamber teams.</p>
        </aside>
        <main class="flex flex-col items-center justify-center bg-white px-4 py-10 sm:px-6">
            <div class="mb-8 lg:hidden"><x-brand /></div>
            <div class="w-full {{ $width }}">{{ $slot }}</div>
        </main>
    </div>
</body>
</html>
