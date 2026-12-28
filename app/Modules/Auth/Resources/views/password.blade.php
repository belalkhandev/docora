@php
    $t = fn (string $key): string => __("auth::messages.password_page.{$key}");
    $config = [
        'send' => url('/api/v1/auth/password/forgot'),
        'reset' => url('/api/v1/auth/password/reset'),
        'login' => url('/api/v1/auth/login'),
        'loginPage' => locale_route('login'),
        'text' => ['tooMany' => $t('too_many'), 'failed' => $t('failed'), 'saved' => $t('saved')],
    ];
@endphp

<x-layouts.auth>
    <div x-data="passwordSteps(@js($config))">
        <h1 class="font-display text-3xl font-bold tracking-tight text-slate-900">{{ $t("{$reason}_title") }}</h1>
        <p x-show="! sent" class="mt-2 text-sm leading-6 text-slate-600">{{ $t("{$reason}_text") }}</p>
        <p x-show="sent" x-cloak role="status" class="mt-2 text-sm leading-6 text-slate-600">{{ $t('sent') }} <span class="font-medium text-slate-900" x-text="phone"></span></p>

        <p x-show="problem" x-cloak x-text="problem" role="alert" class="mt-6 rounded-md bg-rose-50 px-3 py-2.5 text-sm text-rose-700"></p>

        <form x-show="! sent" @submit.prevent="send()" class="mt-8 space-y-4">
            <div class="space-y-1.5">
                <label for="phone" class="block text-sm font-medium text-slate-700">{{ $t('phone') }}</label>
                <input id="phone" x-model="phone" type="tel" inputmode="tel" autocomplete="tel" maxlength="20" required placeholder="01XXXXXXXXX" class="h-11 w-full rounded-md border border-slate-200 bg-white px-3 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20">
                <p x-show="errors.phone" x-cloak x-text="errors.phone" class="text-xs text-rose-600"></p>
            </div>
            <x-ui.button type="submit" size="lg" class="w-full" x-bind:disabled="busy" x-bind:class="busy && 'opacity-60'"><span x-text="busy ? @js($t('busy')) : @js($t('send'))">{{ $t('send') }}</span></x-ui.button>
        </form>

        <form x-show="sent" x-cloak @submit.prevent="save()" class="mt-8 space-y-4">
            <input type="hidden" name="username" autocomplete="username" :value="phone">
            <div class="space-y-1.5">
                <label for="code" class="block text-sm font-medium text-slate-700">{{ $t('code') }}</label>
                <input id="code" x-ref="code" x-model="code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6" class="h-11 w-full rounded-md border border-slate-200 bg-white px-3 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20">
                <p x-show="errors.code" x-cloak x-text="errors.code" class="text-xs text-rose-600"></p>
            </div>
            <div class="space-y-1.5">
                <label for="password" class="block text-sm font-medium text-slate-700">{{ $t('password') }}</label>
                <x-form.password size="lg" name="password" x-model="password" :placeholder="$t('password_hint')" autocomplete="new-password" />
                <p x-show="errors.password" x-cloak x-text="errors.password" class="text-xs text-rose-600"></p>
            </div>
            <x-ui.button type="submit" size="lg" class="w-full" x-bind:disabled="busy" x-bind:class="busy && 'opacity-60'"><span x-text="busy ? @js($t('busy')) : @js($t('save'))">{{ $t('save') }}</span></x-ui.button>
            <div class="flex items-center justify-between text-sm">
                <button type="button" @click="change()" class="font-medium text-brand-700 hover:underline">{{ $t('other') }}</button>
                <button type="button" x-show="wait === 0" @click="send()" :disabled="busy" class="font-medium text-brand-700 hover:underline">{{ $t('again') }}</button>
                <span x-show="wait > 0" class="text-slate-500">{{ $t('again_in') }} <span x-text="wait"></span> {{ $t('seconds') }}</span>
            </div>
        </form>

        <p class="mt-6 text-center text-sm"><a href="{{ locale_route('login') }}" class="font-medium text-brand-700 hover:underline">{{ $t('back') }}</a></p>
    </div>
</x-layouts.auth>
