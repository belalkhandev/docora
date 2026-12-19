@php($copy = ui('doctorSite.articles'))

<x-layouts.doctor :doctor="$doctor">
    <section class="border-b border-slate-200 bg-white">
        <div class="mx-auto max-w-site px-4 py-14 sm:px-6 sm:py-20 lg:px-8">
            <p class="text-xs font-semibold uppercase tracking-[0.16em] text-brand-700">{{ $copy['eyebrow'] }}</p>
            <h1 class="mt-3 max-w-3xl font-display text-4xl font-bold tracking-tight text-slate-900 sm:text-5xl">{{ ui('doctorSite.articles.title', ['name' => $doctor->name]) }}</h1>
            <p class="mt-4 max-w-2xl text-lg leading-8 text-slate-600">{{ ui('doctorSite.articles.description', ['specialty' => mb_strtolower($doctor->specialtyNames())]) }}</p>
        </div>
    </section>

    <div class="mx-auto max-w-site px-4 py-14 sm:px-6 lg:px-8">
        @if ($posts)
            <div x-data="{ visible: 8 }">
                <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($posts as $index => $post)
                        <div x-show="{{ $index }} < visible" @if ($index >= 8) x-cloak @endif class="contents"><x-blog.card :post="$post" /></div>
                    @endforeach
                </div>
                @if (count($posts) > 8)
                    <div x-show="visible < {{ count($posts) }}" class="mt-6 flex justify-center">
                        <button type="button" @click="visible += 8" class="inline-flex h-11 items-center gap-2 rounded-md border border-slate-300 bg-white px-6 text-sm font-semibold text-slate-700 transition-colors hover:border-brand-600 hover:text-brand-700"><x-lucide-chevron-down class="h-4 w-4" />{{ ui('common.viewMore') }}<span class="text-slate-400">(<span x-text="Math.max(0, {{ count($posts) }} - visible)"></span>)</span></button>
                    </div>
                @endif
            </div>
        @else
            <p class="text-base text-slate-600">{{ $copy['empty'] }}</p>
        @endif
    </div>
</x-layouts.doctor>
