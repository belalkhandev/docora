<x-layouts.public>
    <div class="bg-paper">
        <div class="mx-auto max-w-[62rem] px-4 py-10 sm:px-6 sm:py-16">
            <h1 class="text-center font-display text-3xl font-bold tracking-tight text-slate-900 sm:text-[2.6rem] sm:leading-tight">{{ $copy['title'] }}</h1>
            <p class="mt-2 text-center text-base text-slate-600 sm:text-lg">{{ $copy['question'] }}</p>

            <div class="mt-8 grid gap-5 sm:mt-10 md:grid-cols-2 md:gap-6">
                @foreach ([['doctor', 'stethoscope', locale_route('register')], ['organization', 'building-2', locale_route('organizations.apply')]] as [$key, $icon, $href])
                    <section class="flex flex-col rounded-2xl border border-slate-200 bg-white p-6 sm:p-8">
                        <x-dynamic-component :component="'lucide-'.$icon" class="h-10 w-10 text-brand-700" stroke-width="1.6" />
                        <h2 class="mt-4 font-display text-2xl font-bold text-slate-900">{{ $copy[$key]['title'] }}</h2>
                        <p class="mt-2 text-base leading-7 text-slate-600">{{ $copy[$key]['text'] }}</p>
                        <ul class="mb-7 mt-4 flex-1 space-y-2.5">
                            @foreach ($copy[$key]['points'] as $point)
                                <li class="flex gap-2.5 text-base text-slate-800"><x-lucide-check class="mt-0.5 h-5 w-5 shrink-0 text-brand-700" />{{ $point }}</li>
                            @endforeach
                        </ul>
                        <x-ui.button size="lg" :href="$href" class="w-full">{{ $copy[$key]['cta'] }}</x-ui.button>
                    </section>
                @endforeach
            </div>

            <p class="mt-8 text-center text-sm text-slate-600">
                {{ $copy['note'] }} {{ $copy['joined'] }}
                <a href="{{ locale_route('login', ['as' => 'doctor']) }}" class="font-medium text-brand-700 hover:underline">{{ $copy['login'] }}</a>
            </p>
        </div>
    </div>
</x-layouts.public>
