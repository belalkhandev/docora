<x-layouts.public>
    <section class="border-b border-slate-200 bg-white">
        <div class="mx-auto max-w-site px-4 py-14 sm:px-6 sm:py-20 lg:px-8">
            <span class="flex h-12 w-12 items-center justify-center rounded-lg bg-brand-50 text-brand-700"><x-dynamic-component :component="'lucide-'.$icon" class="h-6 w-6" /></span>
            <h1 class="mt-5 max-w-3xl font-display text-4xl font-bold tracking-tight text-slate-900 sm:text-5xl">{{ $copy['title'] }}</h1>
            <p class="mt-4 max-w-2xl text-lg leading-8 text-slate-600">{{ $copy['description'] }}</p>
        </div>
    </section>

    <div class="mx-auto max-w-site px-4 py-14 sm:px-6 lg:px-8">
        @if ($filtered)
            <h2 class="font-display text-2xl font-bold text-slate-900">{{ ui('services.hospitalsWith', ['service' => $copy['title']]) }}</h2>
            @if ($hospitals)
                <div class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($hospitals as $hospital)
                        <x-hospital.card :hospital="$hospital" />
                    @endforeach
                </div>
            @else
                <p class="mt-4 text-base text-slate-600">{{ ui('services.none') }}</p>
            @endif
        @else
            <div class="max-w-2xl rounded-xl border border-slate-200 bg-white p-6 sm:p-8">
                <p class="text-base leading-7 text-slate-700">{{ $copy['body'] }}</p>
                <p class="mt-5 text-sm font-semibold text-slate-900">{{ ui('header.emergency') }} <span class="text-brand-700">{{ ui_number(999) }}</span></p>
            </div>
        @endif

        <div class="mt-10">
            <x-ui.button :href="locale_route('hospitals.index')">{{ ui('services.browse') }}</x-ui.button>
        </div>
    </div>
</x-layouts.public>
