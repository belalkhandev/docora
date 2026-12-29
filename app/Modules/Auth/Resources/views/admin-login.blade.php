@php
    $t = fn (string $key): string => __("auth::messages.admin_login.{$key}");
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
<body class="min-h-full bg-white">
    <main class="flex min-h-screen items-center justify-center px-4 py-10">
        <div class="w-full max-w-[30rem] rounded-2xl border border-slate-200 bg-white p-6 sm:p-10">
            <div class="flex flex-col items-center gap-6 text-center">
                <x-brand />
                <h1 class="font-display text-2xl font-bold tracking-tight text-slate-900">{{ $t('title') }}</h1>
            </div>

            <form method="POST" action="{{ route('admin.login.store') }}" x-data="{ email: @js(old('email', '')), password: '', ...apiForm({ url: @js(route('admin.login.store')) }) }" @submit.prevent="submit($event)" class="mt-8 space-y-6">
                @csrf
                <x-form.input size="xl" icon="user-round" name="email" inputmode="email" x-model="email" :label="$t('login')" :placeholder="$t('login_hint')" autocomplete="username" autofocus />
                <div class="space-y-1.5">
                    <label for="password" class="block text-sm font-medium text-slate-700">{{ __('auth::messages.password') }}</label>
                    <x-form.password size="xl" icon="lock-keyhole" name="password" x-model="password" :placeholder="$t('password_hint')" autocomplete="current-password" :invalid="$errors->has('password')" />
                    @error('password')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
                <x-ui.button type="submit" size="lg" class="w-full" x-bind:disabled="busy" x-bind:class="busy && 'opacity-60'"><span x-text="busy ? @js($t('busy')) : @js($t('submit'))">{{ $t('submit') }}</span></x-ui.button>
            </form>
        </div>
    </main>
</body>
</html>
