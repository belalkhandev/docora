<x-layouts.public>
    <div class="bg-white">
    <section class="border-b border-slate-200 bg-paper">
        <div class="mx-auto grid max-w-site gap-12 px-4 py-16 sm:px-6 sm:py-24 lg:grid-cols-2 lg:items-center lg:gap-16 lg:px-8">
            <div data-reveal>
                <h1 class="font-display text-4xl font-bold leading-tight tracking-tight text-slate-900 sm:text-6xl sm:leading-[1.1]">{{ $copy['hero']['title'] }}</h1>
                <p class="mt-6 max-w-xl text-lg leading-8 text-slate-600">{{ $copy['hero']['description'] }}</p>
                <div class="mt-9 flex flex-wrap gap-3">
                    <x-ui.button size="lg" :href="locale_route('register')">{{ $copy['hero']['cta'] }}</x-ui.button>
                    <x-ui.button size="lg" variant="secondary" href="#pricing">{{ $copy['hero']['secondary'] }}</x-ui.button>
                </div>
            </div>
            <div data-reveal>
                <x-landing.video-frame :url="$videos['hero']" :label="$copy['hero']['video']" />
            </div>
        </div>
    </section>

    <section class="border-b border-slate-200">
        <div data-stagger class="mx-auto grid max-w-site gap-6 px-4 py-10 sm:grid-cols-2 sm:px-6 lg:grid-cols-4 lg:px-8">
            @foreach ($copy['pillars'] as $pillar)
                <div data-stagger-item class="flex items-start gap-4">
                    <span @class(['flex h-11 w-11 shrink-0 items-center justify-center rounded-xl', 'bg-brand-100 text-brand-800' => ! $loop->last, 'bg-accent-100 text-accent-700' => $loop->last])>
                        <x-dynamic-component :component="'lucide-'.$pillar['icon']" class="h-5 w-5" />
                    </span>
                    <div>
                        <p class="font-display text-base font-bold text-slate-900">{{ $pillar['title'] }}</p>
                        <p class="mt-0.5 text-sm leading-6 text-slate-600">{{ $pillar['text'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    <section class="pt-16 sm:pt-24">
        <div class="mx-auto grid max-w-site items-center gap-12 px-4 sm:px-6 lg:grid-cols-2 lg:gap-20 lg:px-8">
            <div data-reveal>
                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-brand-700">{{ $copy['appointments']['eyebrow'] }}</p>
                <h2 class="mt-3 font-display text-3xl font-bold leading-tight tracking-tight text-slate-900 sm:text-[2.5rem]">{{ $copy['appointments']['title'] }}</h2>
                <p class="mt-5 text-lg leading-8 text-slate-600">{{ $copy['appointments']['description'] }}</p>
                <ul class="mt-7 space-y-3.5">
                    @foreach ($copy['appointments']['features'] as $feature)
                        <li class="flex gap-3 text-base leading-7 text-slate-800"><x-lucide-check class="mt-1 h-5 w-5 shrink-0 text-brand-700" />{{ $feature }}</li>
                    @endforeach
                </ul>
            </div>
            <div data-reveal class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl shadow-brand-900/10">
                <div class="flex items-center justify-between border-b border-slate-100 bg-paper px-6 py-4">
                    <span class="font-display text-base font-bold text-slate-900">{{ $copy['appointments']['panel']['title'] }}</span>
                    <span class="text-sm font-semibold text-brand-700">{{ $copy['appointments']['panel']['chamber'] }}</span>
                </div>
                @foreach ($copy['appointments']['panel']['rows'] as $index => $row)
                    <div class="flex items-center gap-4 border-b border-slate-100 px-6 py-4 last:border-b-0">
                        <span class="flex h-9 w-9 items-center justify-center rounded-full bg-brand-50 text-sm font-bold text-brand-700">{{ ui_number($index + 1) }}</span>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-semibold text-slate-900">{{ $row['name'] }}</p>
                            <p class="text-xs text-slate-500">{{ $row['time'] }}</p>
                        </div>
                        <span @class(['rounded-full px-3 py-1 text-xs font-bold', 'bg-brand-100 text-brand-800' => $row['tone'] === 'confirmed', 'bg-accent-100 text-accent-700' => $row['tone'] !== 'confirmed'])>{{ $row['status'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="pt-16 sm:pt-24">
        <div class="mx-auto grid max-w-site items-center gap-12 px-4 sm:px-6 lg:grid-cols-2 lg:gap-20 lg:px-8">
            <div data-reveal class="order-2 lg:order-1">
                <x-landing.video-frame :url="$videos['prescription']" :label="$copy['prescriptions']['video']" />
            </div>
            <div data-reveal class="order-1 lg:order-2">
                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-brand-700">{{ $copy['prescriptions']['eyebrow'] }}</p>
                <h2 class="mt-3 font-display text-3xl font-bold leading-tight tracking-tight text-slate-900 sm:text-[2.5rem]">{{ $copy['prescriptions']['title'] }}</h2>
                <p class="mt-5 text-lg leading-8 text-slate-600">{{ $copy['prescriptions']['description'] }}</p>
                <ul class="mt-7 space-y-3.5">
                    @foreach ($copy['prescriptions']['features'] as $feature)
                        <li class="flex gap-3 text-base leading-7 text-slate-800"><x-lucide-check class="mt-1 h-5 w-5 shrink-0 text-brand-700" />{{ $feature }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    </section>

    <section class="mt-16 border-y border-slate-200 bg-paper sm:mt-24">
        <div class="mx-auto grid max-w-site items-center gap-12 px-4 py-16 sm:px-6 sm:py-24 lg:grid-cols-2 lg:gap-20 lg:px-8">
            <div data-reveal>
                <span class="inline-flex h-8 items-center rounded-full bg-brand-600 px-4 text-sm font-bold text-white">{{ $copy['assistant']['badge'] }}</span>
                <h2 class="mt-5 font-display text-3xl font-bold leading-tight tracking-tight text-slate-900 sm:text-[2.5rem]">{{ $copy['assistant']['title'] }}</h2>
                <p class="mt-5 text-lg leading-8 text-slate-600">{{ $copy['assistant']['description'] }}</p>
                <div class="mt-8 rounded-2xl border border-slate-200 bg-white p-6">
                    <p class="text-xs font-bold uppercase tracking-[0.1em] text-slate-500">{{ $copy['assistant']['premium']['title'] }}</p>
                    <div class="mt-4 flex flex-wrap items-center gap-2.5 text-sm font-semibold">
                        <span class="rounded-lg bg-brand-50 px-3.5 py-2.5 text-brand-800">{{ $copy['assistant']['premium']['profile'] }}</span>
                        <span class="text-lg font-bold text-slate-400">+</span>
                        <span class="rounded-lg bg-brand-50 px-3.5 py-2.5 text-brand-800">{{ $copy['assistant']['premium']['plus'] }} <span class="font-medium text-slate-500">{{ $copy['assistant']['premium']['or'] }}</span> {{ $copy['assistant']['premium']['plus2'] }}</span>
                        <span class="text-lg font-bold text-slate-400">=</span>
                        <span class="rounded-lg bg-brand-600 px-3.5 py-2.5 text-white">{{ $copy['assistant']['premium']['result'] }}</span>
                    </div>
                </div>
            </div>
            <div data-reveal class="mx-auto w-full max-w-md overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-xl shadow-brand-900/10">
                <div class="flex items-center justify-between border-b border-slate-100 bg-paper px-5 py-4">
                    <span class="font-display text-base font-bold text-slate-900">{{ $copy['assistant']['chat']['title'] }}</span>
                    <span class="rounded-full bg-brand-100 px-2.5 py-1 text-xs font-semibold text-brand-800">{{ $copy['assistant']['chat']['mode'] }}</span>
                </div>
                <div class="flex flex-col gap-3 p-5">
                    <p class="max-w-[80%] self-end rounded-2xl bg-brand-600 px-4 py-2.5 text-sm leading-6 text-white">{{ $copy['assistant']['chat']['patient'] }}</p>
                    <p class="max-w-[86%] self-start rounded-2xl bg-slate-100 px-4 py-2.5 text-sm leading-6 text-slate-800">{{ $copy['assistant']['chat']['reply'] }}</p>
                    <div class="flex items-center gap-3 rounded-2xl border border-brand-200 bg-brand-50/50 p-3.5">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-brand-100 font-bold text-brand-700"><x-lucide-user-round class="h-5 w-5" /></span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-bold text-slate-900">{{ $copy['assistant']['chat']['doctor'] }}</p>
                            <p class="truncate text-xs text-slate-500">{{ $copy['assistant']['chat']['meta'] }}</p>
                        </div>
                        <span class="rounded-lg bg-brand-600 px-3.5 py-2 text-xs font-semibold text-white">{{ $copy['assistant']['chat']['book'] }}</span>
                    </div>
                    <p class="max-w-[86%] self-start rounded-2xl bg-slate-100 px-4 py-2.5 text-sm leading-6 text-slate-800">{{ $copy['assistant']['chat']['ask'] }}</p>
                </div>
                <div class="flex items-center gap-2.5 border-t border-slate-100 px-5 py-3.5">
                    <div class="flex h-11 flex-1 items-center rounded-lg border border-slate-200 px-3.5 text-sm text-slate-400">{{ $copy['assistant']['chat']['placeholder'] }}</div>
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-brand-600 text-white" aria-label="{{ $copy['assistant']['chat']['mic'] }}"><x-lucide-mic class="h-5 w-5" /></span>
                </div>
            </div>
        </div>
    </section>

    <section class="bg-brand-950 text-white">
        <div class="mx-auto grid max-w-site items-center gap-12 px-4 py-16 sm:px-6 sm:py-24 lg:grid-cols-2 lg:gap-20 lg:px-8">
            <div data-reveal>
                <span class="inline-flex h-8 items-center rounded-full bg-white px-4 text-sm font-bold text-brand-800">{{ $copy['call']['badge'] }}</span>
                <h2 class="mt-5 font-display text-3xl font-bold leading-tight tracking-tight sm:text-5xl sm:leading-tight">{{ $copy['call']['title'] }}</h2>
                <p class="mt-5 text-lg leading-8 text-brand-200">{{ $copy['call']['description'] }}</p>
                <ol class="mt-8 space-y-5">
                    @foreach ($copy['call']['steps'] as $index => $step)
                        <li class="flex items-start gap-4">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full border-2 border-brand-400 text-sm font-bold text-brand-200">{{ ui_number($index + 1) }}</span>
                            <span class="pt-1 text-base leading-7 text-brand-50">{{ $step }}</span>
                        </li>
                    @endforeach
                </ol>
            </div>
            <div data-reveal class="mx-auto w-full max-w-md space-y-3 rounded-3xl border border-brand-800 bg-brand-900 p-6">
                <div class="flex items-center gap-2.5 border-b border-brand-800 pb-4">
                    <x-lucide-phone class="h-5 w-5 text-brand-300" />
                    <span class="text-sm font-semibold text-brand-100">{{ $copy['call']['chat']['title'] }}</span>
                </div>
                <p class="max-w-[82%] self-end rounded-2xl bg-brand-600 px-4 py-2.5 text-sm leading-6 text-white ml-auto">{{ $copy['call']['chat']['patient'] }}</p>
                <p class="max-w-[82%] rounded-2xl bg-brand-800 px-4 py-2.5 text-sm leading-6 text-brand-50">{{ $copy['call']['chat']['reply'] }}</p>
                <p class="ml-auto max-w-[82%] rounded-2xl bg-brand-600 px-4 py-2.5 text-sm leading-6 text-white">{{ $copy['call']['chat']['patient2'] }}</p>
                <p class="max-w-[82%] rounded-2xl bg-brand-800 px-4 py-2.5 text-sm leading-6 text-brand-50">{{ $copy['call']['chat']['confirm'] }}</p>
                <p class="mt-2 rounded-xl bg-brand-50 px-4 py-3 text-sm font-semibold text-brand-900">{{ $copy['call']['chat']['saved'] }}</p>
            </div>
        </div>
    </section>

    <x-landing.section id="how-to-join" :eyebrow="$copy['steps']['eyebrow']" :title="$copy['steps']['title']">
        <div class="relative">
            <div class="absolute bottom-6 left-6 top-6 w-0.5 bg-brand-100 lg:bottom-auto lg:left-6 lg:right-6 lg:top-6 lg:h-0.5 lg:w-auto" aria-hidden="true"></div>
            <ol data-stagger class="relative grid gap-10 lg:grid-cols-5 lg:gap-6">
                @foreach ($copy['steps']['items'] as $index => $step)
                    <li data-stagger-item class="flex gap-5 lg:block">
                        <span @class(['relative flex h-12 w-12 shrink-0 items-center justify-center rounded-full border-2 border-brand-600 font-display text-lg font-bold', 'bg-brand-600 text-white' => $loop->last, 'bg-white text-brand-700' => ! $loop->last])>{{ ui_number($index + 1) }}</span>
                        <div class="lg:mt-5">
                            <h3 class="font-display text-lg font-bold leading-snug text-slate-900">{{ $step['title'] }}</h3>
                            <p class="mt-2 text-sm leading-7 text-slate-600">{{ $step['description'] }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </div>
    </x-landing.section>

    <x-landing.section id="pricing" :eyebrow="$copy['plans']['eyebrow']" :title="$copy['plans']['title']" :description="$copy['plans']['description']" class="border-t border-slate-200 bg-paper">
        @isset($copy['plans']['trial'])
            <div class="mb-8 flex items-start gap-4 rounded-2xl border border-emerald-200 bg-emerald-50 p-6">
                <x-lucide-gift class="mt-1 h-6 w-6 shrink-0 text-emerald-700" />
                <div>
                    <p class="font-display text-xl font-bold text-emerald-900">{{ $copy['plans']['trial']['title'] }}</p>
                    <p class="mt-1 text-base leading-7 text-emerald-900">{{ $copy['plans']['trial']['description'] }}</p>
                </div>
            </div>
        @endisset
        <div data-stagger class="grid gap-6 md:grid-cols-3">
            @foreach ($copy['plans']['items'] as $plan)
                @php($featured = $loop->last)
                <article data-stagger-item @class(['relative flex flex-col overflow-hidden rounded-2xl bg-white p-7', 'border-2 border-brand-600 shadow-xl shadow-brand-600/10' => $featured, 'border border-slate-200' => ! $featured])>
                    @isset($plan['off'])
                        <span class="absolute -right-14 top-8 w-52 rotate-45 bg-[#E11D48] py-2 text-center text-base font-bold uppercase tracking-wide text-white shadow-md shadow-[#E11D48]/30">{{ $plan['off'] }}</span>
                    @endisset
                    <span class="text-sm font-bold text-brand-700">{{ $plan['tag'] }}</span>
                    <h3 @class(['mt-3 font-display text-2xl font-bold leading-snug text-slate-900', 'pr-10' => isset($plan['off'])])>{{ $plan['name'] }}</h3>
                    <p class="mt-2 min-h-[4.5rem] text-sm leading-6 text-slate-600">{{ $plan['description'] }}</p>
                    <p class="mt-5 flex flex-wrap items-baseline gap-x-2 gap-y-0">
                        @isset($plan['was'])
                            <span class="w-full text-lg font-semibold text-slate-400 line-through decoration-2" aria-label="{{ $plan['was'] }}">{{ $plan['was'] }}</span>
                        @endisset
                        <span class="font-display text-5xl font-bold tracking-tight text-slate-900">{{ $plan['price'] }}</span>
                        <span class="text-lg font-semibold text-slate-500">{{ $plan['period'] }}</span>
                    </p>
                    <ul class="mt-6 flex-1 space-y-3 border-t border-slate-200 pt-6 text-sm leading-6">
                        @foreach ($plan['features'] as $feature)
                            <li class="flex gap-3 text-slate-800"><x-lucide-check class="mt-1 h-4 w-4 shrink-0 text-brand-600" />{{ $feature }}</li>
                        @endforeach
                    </ul>
                    <x-ui.button size="lg" :variant="$featured ? 'primary' : 'secondary'" :href="locale_route('register')" class="mt-8 w-full">{{ $plan['cta'] }}</x-ui.button>
                </article>
            @endforeach
        </div>
    </x-landing.section>

    <x-landing.section id="faq" :eyebrow="$copy['faq']['eyebrow']" :title="$copy['faq']['title']" class="border-t border-slate-200">
        <div class="max-w-4xl border-t border-slate-300">
            @foreach ($copy['faq']['items'] as $item)
                <details class="group border-b border-slate-200">
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-6 py-5 font-display text-xl font-bold text-slate-900 [&::-webkit-details-marker]:hidden">
                        {{ $item['question'] }}
                        <x-lucide-plus class="h-5 w-5 shrink-0 text-slate-400 transition-transform group-open:rotate-45" />
                    </summary>
                    <p class="max-w-2xl pb-6 text-base leading-7 text-slate-600">{{ $item['answer'] }}</p>
                </details>
            @endforeach
        </div>
    </x-landing.section>

    <section class="bg-brand-800">
        <div class="mx-auto flex max-w-site flex-col gap-8 px-4 py-16 sm:px-6 lg:flex-row lg:items-center lg:justify-between lg:px-8 lg:py-20">
            <h2 class="max-w-2xl font-display text-3xl font-bold leading-tight tracking-tight text-white sm:text-5xl sm:leading-tight">{{ $copy['cta']['title'] }} <span class="text-brand-200">{{ $copy['cta']['titleAccent'] }}</span></h2>
            <div class="flex flex-wrap gap-3">
                <a href="{{ locale_route('register') }}" class="inline-flex h-12 items-center rounded-md bg-white px-6 text-sm font-semibold text-brand-900 hover:bg-brand-50">{{ $copy['cta']['register'] }}</a>
                <a href="{{ locale_route('login', ['as' => 'doctor']) }}" class="inline-flex h-12 items-center rounded-md border border-brand-500 px-6 text-sm font-semibold text-white hover:bg-brand-700">{{ $copy['cta']['login'] }}</a>
            </div>
        </div>
    </section>
    </div>
</x-layouts.public>
