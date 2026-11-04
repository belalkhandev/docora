@php($copy = ui('hospitals'))

<x-layouts.public>
    <div class="mx-auto max-w-site px-4 py-10 sm:px-6 sm:py-14 lg:px-8">
        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-brand-700">{{ $copy['eyebrow'] }}</p>
        <h1 class="mt-3 max-w-3xl font-display text-4xl font-bold tracking-tight text-slate-900 sm:text-5xl">{{ $copy['title'] }}</h1>
        <p class="mt-4 max-w-2xl text-base leading-7 text-slate-600">{{ $copy['description'] }}</p>

        <section class="mt-12" x-data="{ visible: 8 }">
            <h2 class="font-display text-2xl font-bold text-slate-900">{{ $copy['popular'] }}</h2>
            <div class="mt-6">
                <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($popular as $index => $hospital)
                        <div x-show="{{ $index }} < visible" @if ($index >= 8) x-cloak @endif class="contents"><x-hospital.card :hospital="$hospital" /></div>
                    @endforeach
                </div>
                @if (count($popular) > 8)
                    <div x-show="visible < {{ count($popular) }}" class="mt-6 flex justify-center">
                        <button type="button" @click="visible += 8" class="inline-flex h-11 items-center gap-2 rounded-md border border-slate-300 bg-white px-6 text-sm font-semibold text-slate-700 transition-colors hover:border-brand-600 hover:text-brand-700"><x-lucide-chevron-down class="h-4 w-4" />{{ ui('common.viewMore') }}<span class="text-slate-400">(<span x-text="Math.max(0, {{ count($popular) }} - visible)"></span>)</span></button>
                    </div>
                @endif
            </div>
        </section>

        @if ($others)
            <section class="mt-14" x-data="{ visible: 8 }">
                <div class="flex items-baseline justify-between gap-4">
                    <h2 class="font-display text-2xl font-bold text-slate-900">{{ $copy['all'] }}</h2>
                    <p class="text-sm text-slate-500">{{ ui('hospitals.count', ['count' => ui_number($total)]) }}</p>
                </div>
                <div class="mt-6">
                    <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($others as $index => $hospital)
                            <div x-show="{{ $index }} < visible" @if ($index >= 8) x-cloak @endif class="contents"><x-hospital.card :hospital="$hospital" /></div>
                        @endforeach
                    </div>
                    @if (count($others) > 8)
                        <div x-show="visible < {{ count($others) }}" class="mt-6 flex justify-center">
                            <button type="button" @click="visible += 8" class="inline-flex h-11 items-center gap-2 rounded-md border border-slate-300 bg-white px-6 text-sm font-semibold text-slate-700 transition-colors hover:border-brand-600 hover:text-brand-700"><x-lucide-chevron-down class="h-4 w-4" />{{ ui('common.viewMore') }}<span class="text-slate-400">(<span x-text="Math.max(0, {{ count($others) }} - visible)"></span>)</span></button>
                        </div>
                    @endif
                </div>
            </section>
        @endif
    </div>
</x-layouts.public>
