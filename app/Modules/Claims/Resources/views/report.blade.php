@php($text = __('claims::messages.report'))

<form method="POST" action="{{ locale_route('doctors.report.store', ['doctor' => $doctor->slug]) }}" x-data="apiForm({ url: @js(url("/api/v1/doctors/{$doctor->slug}/report")) })" @submit.prevent="submit($event)" class="mt-8 space-y-4">
    @csrf
    <fieldset class="space-y-1.5">
        <legend class="block text-sm font-medium text-slate-700">{{ $text['kind'] }}</legend>
        <div class="grid grid-cols-2 gap-2">
            @foreach (['correction', 'removal'] as $kind)
                <label class="cursor-pointer">
                    <input type="radio" name="kind" value="{{ $kind }}" required class="peer sr-only" @checked(old('kind', 'correction') === $kind)>
                    <span class="flex h-11 items-center justify-center rounded-md border border-slate-200 bg-white px-2 text-center text-sm font-medium text-slate-600 transition-colors hover:border-slate-300 peer-checked:border-brand-600 peer-checked:bg-brand-50 peer-checked:text-brand-700 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500/30">{{ $text[$kind] }}</span>
                </label>
            @endforeach
        </div>
        @error('kind')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
    </fieldset>
    <div class="grid gap-4 sm:grid-cols-2">
        <x-form.input size="lg" name="name" :label="$text['name']" autocomplete="name" maxlength="120" required />
        <x-form.input size="lg" name="phone" type="tel" :label="$text['phone']" placeholder="01XXXXXXXXX" autocomplete="tel" required />
    </div>
    <p class="text-xs text-slate-500">{{ $text['phone_hint'] }}</p>
    <x-form.textarea name="message" :label="$text['message']" rows="4" maxlength="1000" placeholder="{{ $text['message_hint'] }}" />
    <x-ui.button type="submit" size="lg" class="w-full" x-bind:disabled="busy" x-bind:class="busy && 'opacity-60'"><span x-text="busy ? @js($text['busy']) : @js($text['submit'])">{{ $text['submit'] }}</span></x-ui.button>
</form>
