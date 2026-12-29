<x-layouts.auth>
    <x-auth.heading icon="shield-check" :title="__('auth::messages.verify_page.title')">
        {!! __('auth::messages.verify_page.text', ['email' => '<span class="font-medium text-slate-900">'.e($email).'</span>', 'phone' => '<span class="font-medium text-slate-900">'.e($phone).'</span>']) !!}
    </x-auth.heading>

    @if (session('status'))
        <p role="status" class="mt-6 rounded-md border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm text-emerald-700">{{ session('status') }}</p>
    @endif

    <p data-form-status role="status" class="mt-6 hidden rounded-md border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm text-emerald-700"></p>

    <form x-data="apiForm({ url: @js(url('/api/v1/auth/verify')) })" @submit.prevent="submit($event)" @api-form-error.window="$dispatch('otp-reset')" method="POST" action="{{ locale_route('verification.verify') }}" class="mt-8">
        @csrf
        <x-form.otp />

        <x-ui.button type="submit" size="lg" class="mt-6 w-full" x-bind:disabled="busy" x-bind:class="busy && 'opacity-60'"><span x-text="busy ? @js(__('auth::messages.verify_page.busy')) : @js(__('auth::messages.verify_page.submit'))">{{ __('auth::messages.verify_page.submit') }}</span></x-ui.button>
    </form>

    <form x-data="apiForm({ url: @js(url('/api/v1/auth/verify/resend')) })" @submit.prevent="submit($event)" method="POST" action="{{ locale_route('verification.resend') }}" class="mt-5 text-center">
        @csrf
        <button type="submit" class="text-sm font-medium text-brand-700 hover:underline">{{ __('auth::messages.verify_page.again') }}</button>
        @if ($wait > 0)<span class="text-xs text-slate-400"> · {{ __('auth::messages.verify_page.again_in', ['seconds' => ui_number($wait, 0)]) }}</span>@endif
    </form>

    <form method="POST" action="{{ locale_route('logout') }}" class="mt-8 text-center">
        @csrf
        <button type="submit" class="text-sm text-slate-500 hover:text-slate-700 hover:underline">{{ __('auth::messages.logout') }}</button>
    </form>
</x-layouts.auth>
