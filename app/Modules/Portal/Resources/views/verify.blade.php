@php($w = fn (string $key): string => __("auth::messages.portal.{$key}"))

<x-layouts.auth>
    <x-auth.heading icon="message-square-text" :title="$w('enter')">{!! str_replace(':phone', '<span class="whitespace-nowrap font-semibold text-slate-900">'.e($phone).'</span>', e($w('sent'))) !!}</x-auth.heading>

    @error('phone')<p role="alert" class="mt-6 rounded-md bg-rose-50 px-3 py-2.5 text-center text-sm text-rose-700">{{ $message }}</p>@enderror

    <form method="POST" action="{{ route('portal.verify.check') }}" x-data="{ busy: false }" @submit="busy ? $event.preventDefault() : (busy = true)" @pageshow.window="busy = false" class="mt-8">
        @csrf
        <x-form.otp />
        <x-ui.button type="submit" size="lg" class="mt-6 w-full" x-bind:disabled="busy" x-bind:class="busy && 'opacity-60'"><span x-text="busy ? @js($w('checking')) : @js($w('login'))">{{ $w('login') }}</span></x-ui.button>
    </form>

    <form method="POST" action="{{ route('portal.send') }}" x-data="{ wait: @js($resendIn), busy: false }" x-init="const timer = setInterval(() => wait > 0 ? wait-- : clearInterval(timer), 1000)" @submit="busy = true" @pageshow.window="busy = false" class="mt-6 text-center text-sm text-slate-600">
        @csrf
        <input type="hidden" name="phone" value="{{ $phone }}">
        {{ $w('no_code') }}
        <button type="submit" x-bind:disabled="wait > 0 || busy" x-text="wait > 0 ? @js($w('again_in')).replace(':seconds', wait) : @js($w('again'))" class="font-semibold text-brand-700 hover:underline disabled:cursor-not-allowed disabled:text-slate-500 disabled:no-underline">{{ $w('again') }}</button>
    </form>

    <p class="mt-8 border-t border-slate-200 pt-6 text-center text-sm"><a href="{{ locale_route('login', ['as' => 'patient']) }}" class="inline-flex items-center gap-1.5 font-medium text-brand-700 hover:underline"><x-lucide-arrow-left class="h-4 w-4" />{{ $w('other') }}</a></p>
</x-layouts.auth>
