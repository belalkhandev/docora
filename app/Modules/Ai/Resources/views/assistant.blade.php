@php($copy = ui('ai'))

<x-layouts.public>
    <div class="mx-auto max-w-3xl px-4 py-10 sm:px-6 sm:py-14 lg:px-8">
        <div class="text-center">
            <p class="text-xs font-semibold uppercase tracking-[0.16em] text-brand-700">{{ $copy['eyebrow'] }}</p>
            <h1 class="mt-3 font-display text-4xl font-bold tracking-tight text-slate-900 sm:text-5xl">{{ $copy['title'] }}</h1>
            <p class="mx-auto mt-3 max-w-xl text-base leading-7 text-slate-600">{{ $copy['description'] }}</p>
        </div>

        <div class="mt-8 space-y-6" x-data="symptoms({ url: '{{ locale_route('ai.assistant.check') }}' })">
            <form @submit.prevent="ask(text)" class="rounded-xl border border-slate-200 bg-white p-4 sm:p-5">
                <textarea rows="3" x-model="text" placeholder="{{ $copy['placeholder'] }}" aria-label="{{ $copy['inputLabel'] }}" :aria-invalid="!!error" class="w-full resize-none rounded-md border-0 bg-white px-1 py-2 text-sm leading-6 text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-0"></textarea>
                <div class="mt-2 flex items-center justify-between gap-3 border-t border-slate-100 pt-3">
                    <p class="text-xs" :class="error ? 'text-rose-600' : 'text-slate-500'" x-text="error || @js($copy['privacy'])"></p>
                    <button type="submit" :disabled="pending || !text.trim()" class="inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-md bg-brand-600 px-4 text-sm font-medium text-white transition-colors hover:bg-brand-700 disabled:pointer-events-none disabled:opacity-60">
                        <x-lucide-loader-circle x-show="pending" class="h-4 w-4 animate-spin" />
                        <x-lucide-send x-show="!pending" class="h-4 w-4" />
                        <span x-text="pending ? @js($copy['analysing']) : @js($copy['ask'])"></span>
                    </button>
                </div>
            </form>

            <div x-show="exchanges.length === 0" class="flex flex-wrap justify-center gap-2">
                @foreach ($copy['examples'] as $example)
                    <button type="button" :disabled="pending" @click="text = @js($example); ask(@js($example))" class="rounded-full border border-slate-200 bg-white px-3.5 py-1.5 text-sm text-slate-600 hover:border-brand-300 hover:text-brand-700 disabled:opacity-60">{{ $example }}</button>
                @endforeach
            </div>

            <template x-for="exchange in exchanges" :key="exchange.id"><div x-html="exchange.html"></div></template>

            <p class="text-center text-xs leading-5 text-slate-500">{{ $copy['disclaimer'] }}</p>
        </div>
    </div>
</x-layouts.public>
