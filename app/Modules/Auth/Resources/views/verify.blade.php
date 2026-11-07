<x-layouts.auth width="max-w-[35.5rem]">
    <h1 class="font-display text-3xl font-bold tracking-tight text-slate-900">Verify your account</h1>
    <p class="mt-2 text-sm leading-6 text-slate-600">
        We sent one 6-digit code to <span class="font-medium text-slate-900">{{ $email }}</span> and <span class="font-medium text-slate-900">{{ $phone }}</span>. Enter it below to verify both.
    </p>

    @if (session('status'))
        <p role="status" class="mt-6 rounded-md border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm text-emerald-700">{{ session('status') }}</p>
    @endif

    <p data-form-status role="status" class="mt-6 hidden rounded-md border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm text-emerald-700"></p>

    <form x-data="apiForm({ url: @js(url('/api/v1/auth/verify')) })" @submit.prevent="submit($event)" @api-form-error.window="$dispatch('otp-reset')" method="POST" action="{{ locale_route('verification.verify') }}" class="mt-8">
        @csrf
        <div x-data="otpInput()" @otp-reset.window="reset()">
        <input type="hidden" name="code" :value="code">

        <div x-ref="boxes" role="group" aria-label="6-digit verification code" class="flex items-center justify-center gap-2 sm:gap-3">
            @foreach (range(0, 5) as $index)
                <input
                    data-box
                    type="text"
                    inputmode="numeric"
                    autocomplete="{{ $index === 0 ? 'one-time-code' : 'off' }}"
                    maxlength="6"
                    aria-label="Digit {{ $index + 1 }}"
                    @if ($index === 0) autofocus @endif
                    @input="input({{ $index }}, $event)"
                    @keydown="keydown({{ $index }}, $event)"
                    @paste="paste({{ $index }}, $event)"
                    @focus="$event.target.select()"
                    class="h-14 w-11 rounded-lg border bg-white text-center font-mono text-2xl font-semibold text-slate-900 transition-colors focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:h-16 sm:w-14 {{ $errors->has('code') ? 'border-rose-400' : 'border-slate-300' }}"
                >
                @if ($index % 2 === 1 && $index < 5)
                    <span aria-hidden="true" class="select-none text-2xl font-bold text-slate-400">·</span>
                @endif
            @endforeach
        </div>

        <p data-error-for="code" class="mt-3 text-center text-sm text-rose-600">@error('code'){{ $message }}@enderror</p>
        </div>

        <x-ui.button type="submit" class="mt-10 h-11 w-full" x-bind:disabled="busy" x-bind:class="busy && 'opacity-60'"><span x-text="busy ? 'Verifying…' : 'Verify'">Verify</span></x-ui.button>
    </form>

    <form x-data="apiForm({ url: @js(url('/api/v1/auth/verify/resend')) })" @submit.prevent="submit($event)" method="POST" action="{{ locale_route('verification.resend') }}" class="mt-5 text-center">
        @csrf
        <button type="submit" class="text-sm font-medium text-brand-700 hover:underline">Send a new code</button>
        @if ($wait > 0)<span class="text-xs text-slate-400"> · you can request another in {{ $wait }}s</span>@endif
    </form>

    <form method="POST" action="{{ locale_route('logout') }}" class="mt-8 text-center">
        @csrf
        <button type="submit" class="text-sm text-slate-500 hover:text-slate-700 hover:underline">Log out</button>
    </form>
</x-layouts.auth>
