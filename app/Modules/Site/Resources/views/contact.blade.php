<x-layouts.public>
    <div class="bg-white">
    <section class="border-b border-slate-200 bg-paper">
        <div class="mx-auto max-w-site px-4 py-12 sm:px-6 sm:py-20 lg:px-8">
            <div data-reveal>
                <h1 class="font-display text-4xl font-bold leading-tight tracking-tight text-slate-900 sm:text-6xl sm:leading-[1.1]">{{ $copy['title'] }}</h1>
                <p class="mt-5 max-w-xl text-lg leading-8 text-slate-600">{{ $copy['description'] }}</p>
            </div>
        </div>
    </section>

    <section class="py-12 sm:py-20">
        <div class="mx-auto grid max-w-site gap-12 px-4 sm:px-6 lg:grid-cols-[1fr_1.4fr] lg:gap-20 lg:px-8">
            <div data-reveal>
                <p class="text-sm font-medium text-slate-600">{{ $copy['emailLabel'] }}</p>
                <a href="mailto:{{ $email }}" class="mt-2 inline-block break-all font-display text-2xl font-bold text-brand-700 underline decoration-brand-300 underline-offset-4 hover:decoration-brand-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600 sm:text-3xl">{{ $email }}</a>
                <p class="mt-5 max-w-md text-base leading-7 text-slate-600">{{ $copy['tip'] }}</p>
                <div class="mt-7 flex flex-wrap gap-3">
                    <x-ui.button size="lg" href="mailto:{{ $email }}"><x-lucide-mail class="h-4 w-4" />{{ $copy['emailCta'] }}</x-ui.button>
                    <x-ui.button size="lg" variant="secondary" :href="locale_route('home').'#faq'">{{ $copy['faq'] }}</x-ui.button>
                </div>
                <div class="mt-10 border-t border-slate-200 pt-6">
                    <p class="font-display text-base font-bold text-slate-900">{{ $copy['medicalTitle'] }}</p>
                    <p class="mt-1 max-w-md text-base leading-7 text-slate-600">{{ $copy['medicalText'] }}</p>
                </div>
            </div>

            <div data-reveal data-delay="0.1">
                <h2 class="font-display text-2xl font-bold leading-tight tracking-tight text-slate-900 sm:text-3xl">{{ $copy['topicsTitle'] }}</h2>
                <p class="mt-2 text-base leading-7 text-slate-600">{{ $copy['topicsHint'] }}</p>
                <ul class="mt-6 divide-y divide-slate-200 border-y border-slate-200">
                    @foreach ($copy['topics'] as $topic)
                        <li>
                            <a href="mailto:{{ $email }}?subject={{ rawurlencode($topic['subject']) }}" class="group flex items-center gap-4 py-5 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600">
                                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-brand-100 text-brand-800">
                                    <x-dynamic-component :component="'lucide-'.$topic['icon']" class="h-5 w-5" />
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block font-display text-lg font-bold text-slate-900 group-hover:text-brand-700">{{ $topic['title'] }}</span>
                                    <span class="mt-0.5 block text-base leading-7 text-slate-600">{{ $topic['text'] }}</span>
                                </span>
                                <x-lucide-arrow-right class="h-5 w-5 shrink-0 text-slate-400 group-hover:text-brand-700" />
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </section>
    </div>
</x-layouts.public>
