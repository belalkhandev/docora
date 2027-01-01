@php
    $text = __('claims::messages.claim');
    $code = [
        'codeUrl' => url("/api/v1/doctors/{$doctor->slug}/claim/code"),
        'sendLabel' => __('reviews::messages.send_code'),
        'resendLabel' => __('reviews::messages.resend_in'),
        'sentNote' => __('reviews::messages.code_sent'),
        'networkNote' => __('reviews::messages.network'),
    ];
@endphp

<form method="POST" action="{{ locale_route('doctors.claim.store', ['doctor' => $doctor->slug]) }}" enctype="multipart/form-data" x-data="apiForm({ url: @js(url("/api/v1/doctors/{$doctor->slug}/claim")) })" @submit.prevent="submit($event)" class="mt-8 space-y-4">
    @csrf
    <x-form.input size="lg" name="name" :label="$text['name']" autocomplete="name" maxlength="120" required />
    <div x-data="reviewForm(@js($code))" class="space-y-4">
        <div class="grid gap-4 sm:grid-cols-[1fr_auto]">
            <x-form.input size="lg" name="phone" type="tel" :label="$text['phone']" placeholder="01XXXXXXXXX" autocomplete="tel" required />
            <button type="button" @click="sendCode($el.closest('form'))" :disabled="wait > 0 || sending" class="inline-flex h-11 items-center justify-center rounded-md border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-700 hover:border-brand-600 hover:text-brand-700 disabled:pointer-events-none disabled:opacity-60 sm:mt-[1.625rem]">
                <span x-text="buttonLabel">{{ $code['sendLabel'] }}</span>
            </button>
        </div>
        <p x-show="note" x-text="note" x-cloak role="status" class="text-sm text-slate-600"></p>
        <x-form.input size="lg" name="code" :label="__('reviews::messages.code')" inputmode="numeric" autocomplete="one-time-code" maxlength="4" required />
    </div>
    <div class="grid gap-4 sm:grid-cols-2">
        <x-form.input size="lg" name="email" type="email" :label="$text['email']" placeholder="you@example.com" autocomplete="email" required />
        <x-form.input size="lg" name="registration_number" :label="$text['bmdc']" maxlength="40" required />
    </div>
    <div class="space-y-1.5">
        <label for="certificate" class="block text-sm font-medium text-slate-700">{{ $text['certificate'] }}</label>
        <input id="certificate" name="certificate" type="file" accept=".jpg,.jpeg,.png,.webp,.pdf" required aria-describedby="certificate_hint" class="h-11 w-full rounded-md border border-slate-200 bg-white px-3 py-[0.3125rem] text-sm text-slate-900 file:mr-3 file:h-8 file:cursor-pointer file:rounded file:border-0 file:bg-brand-50 file:px-3 file:text-sm file:font-medium file:text-brand-700 hover:file:bg-brand-100 focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 {{ $errors->has('certificate') ? 'border-rose-400' : '' }}">
        <p id="certificate_hint" class="text-xs text-slate-500">{{ $text['certificate_hint'] }}</p>
        @error('certificate')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
    </div>
    <x-ui.button type="submit" size="lg" class="w-full" x-bind:disabled="busy" x-bind:class="busy && 'opacity-60'"><span x-text="busy ? @js($text['busy']) : @js($text['submit'])">{{ $text['submit'] }}</span></x-ui.button>
</form>
