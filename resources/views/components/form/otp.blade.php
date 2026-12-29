<div x-data="otpInput()" @otp-reset.window="reset()">
    <input type="hidden" name="code" :value="code">

    <div x-ref="boxes" role="group" aria-label="{{ __('auth::messages.verify_page.code_label') }}" class="flex items-center justify-center gap-1.5 sm:gap-3">
        @foreach (range(0, 5) as $index)
            <input
                data-box
                type="text"
                inputmode="numeric"
                autocomplete="{{ $index === 0 ? 'one-time-code' : 'off' }}"
                maxlength="6"
                aria-label="{{ __('auth::messages.verify_page.digit', ['n' => ui_number($index + 1, 0)]) }}"
                @if ($index === 0) autofocus @endif
                @input="input({{ $index }}, $event)"
                @keydown="keydown({{ $index }}, $event)"
                @paste="paste({{ $index }}, $event)"
                @focus="$event.target.select()"
                class="h-14 w-0 min-w-0 max-w-14 flex-1 rounded-lg border bg-white text-center font-mono text-2xl font-semibold text-slate-900 transition-colors focus:border-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:h-16 {{ $errors->has('code') ? 'border-rose-400' : 'border-slate-300' }}"
            >
            @if ($index % 2 === 1 && $index < 5)
                <span aria-hidden="true" class="select-none text-2xl font-bold text-slate-400">·</span>
            @endif
        @endforeach
    </div>

    <p data-error-for="code" role="alert" class="mt-3 text-center text-sm text-rose-600">@error('code'){{ $message }}@enderror</p>
</div>
